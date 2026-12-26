<?php

namespace App\Reading;

/** Finds the items, charges and total in the printed lines of a receipt, using only rules. */
final class ReceiptText
{
    private const MONEY = '(?:RM|MYR|S?\$)?\s?(-?)\s?(?:RM|MYR|S?\$)?\s?(\d{1,3}(?:,\d{3})+|\d{1,6})\s?[.,]\s?(\d{2})(-?)';

    private const TOTAL = '/\b(grand\s*total|total|t0tal|jumlah|amount\s*(due|payable)|nett?(\s*(total|amount|amt))?|balance\s*due|bill\s*amount|amt)\b/i';

    private const SUBTOTAL = '/\bsub\s*[-.]?\s*t[o0c]t|jumlah\s*kecil|exclu|excl\b|before|taxable|t[o0]tal\s*(sales?|amount|amt)?\s*\(?\s*(excl|0%|6%)/i';

    private const NOT_MONEY_TOTAL = '/(qty|quantity|items?|pcs|pax|kuantiti|disc(ount)?|savings?|sav(ed|ing)|gst|sst|tax|cukai|points?)\b/i';

    private const TAX = '/(?:\b|total\s*)(gst|g\.s\.t|sst|s\.s\.t|[a-z]*\s*tax|cukai|vat)\b/i';

    private const CHARGE = '/serv(ice|is)?\.?\s*(charge|chg|chrg|tax)|\bsvc|\bs\.?\s?chg\b|\bs\/c\b|caj\s*(perkhidmatan|servis)|round|pembundaran|pelarasan|bundar|disc|diskaun|voucher|promo\b|rebate|delivery|takeaway\s*charge|packaging\s*charge/i';

    private const LESS = '/disc|diskaun|voucher|promo\b|rebate/i';

    private const PAID = '/\b(cash|tunai|change|baki|visa|master\s*(card)?|debit|credit|card|mydebit|amex|tendered?|tender|payment|paid|bayaran|dibayar|received|touch\s*.?n\s*go|tng|grab\s*pay|boost|e-?wallet|duitnow|qr\s*pay|balance)\b/i';

    private const NOT_ITEM = '/\b(qty|description|descr?|u\.?\s?price|unit\s*price)\b|\b(tel|fax|phone|invoice|inv|receipt|resit|bill|table|meja|date|tarikh|time|masa|cashier|juruwang|pax|cover|order|gst\s*(id|no|reg)|reg|co\.?\s*no|summary)\b\s*(no|id|#|:|\.)/i';

    /**
     * @param  list<array{text: string, sure: float}>  $lines  in reading order, with how sure the reader was from 0 to 100
     * @return array<string, mixed> the same shape as a model's answer, not yet trusted, and how sure the names are
     */
    public static function parse(array $lines): array
    {
        $items = $charges = $totals = [];
        $name = null;
        $sure = [];
        $place = 'items';
        foreach ($lines as ['text' => $text, 'sure' => $howSure]) {
            $text = trim((string) preg_replace('/\s+/u', ' ', $text));
            // The amount closes the line, though a tax code such as "SR" or "(T)" may follow it.
            if (! preg_match('/^(.*?)(?:^|[\s.:=(-])\s*'.self::MONEY.'\)?\s*(?:[(*]?\s?[A-Z0]{1,3}\s?[)*]?|[^\w\s]{1,2})?$/u', $text, $m)) {
                if ($place === 'items') {
                    $name = self::letters($text) >= 3 && ! preg_match(self::NOT_ITEM, $text) ? ['text' => $text, 'sure' => $howSure] : null;
                }

                continue;
            }
            $label = trim($m[1], " \t.:=-_~*|");
            $amount = str_replace(',', '', $m[3]).'.'.$m[4];
            $negative = $m[2] === '-' || $m[5] === '-';

            $isTotal = preg_match(self::TOTAL, $label);
            if (preg_match(self::SUBTOTAL, $label) || ($place === 'items' && $isTotal && preg_match('/qty|quantity|items?\b/i', $label))) {
                $place = $place === 'items' ? 'charges' : $place;
            } elseif (preg_match(self::CHARGE, $label) && ! ($isTotal && preg_match('/round(ed|ing)$|bundar$/i', $label))) {
                if ($place !== 'paid' && ($place !== 'total' || preg_match('/round|bundar|pelarasan/i', $label))) {
                    $charges[] = ['name' => self::tidy($label), 'amount' => ($negative || preg_match(self::LESS, $label) ? '-' : '').$amount, 'tax' => (bool) preg_match(self::TAX, $label)];
                    $sure[] = $howSure;
                    $place = $place === 'items' && ! preg_match(self::LESS, $label) ? 'charges' : $place;
                }
            } elseif ($isTotal && ! preg_match(self::NOT_MONEY_TOTAL, (string) preg_replace('/\(.*\binc.*$|\b(incl|with|termasuk).*$/i', '', $label))) {
                if ($place !== 'paid') {
                    $totals[] = $amount;
                    $place = 'total';
                }
            } elseif (preg_match(self::PAID, $label)) {
                $place = $totals ? 'paid' : $place;
            } elseif (preg_match(self::TAX, $label)) {
                if ($place === 'items' || $place === 'charges') {
                    $charges[] = ['name' => self::tidy($label), 'amount' => $amount, 'tax' => true];
                    $sure[] = $howSure;
                    $place = 'charges';
                }
            } elseif ($place === 'items' && ! preg_match(self::NOT_ITEM, $label)) {
                $items[] = ['label' => $label, 'above' => $name, 'amount' => ($negative ? '-' : '').$amount, 'sure' => $howSure];
            } elseif ($place === 'total' && self::letters($label) >= 3) {
                // More goods after a total means that it was the total of one part only.
                $sure[] = 0.0;
            }
            $name = null;
        }
        [$items, $itemsSure] = self::items($items);
        $charges = self::added($items, $charges, end($totals) ?: null);
        // Tax and service come to about 16% here. Much more means that some other amount was taken for them.
        if (array_sum(array_map(fn ($c) => max(0, (float) $c['amount']), $charges)) > .3 * array_sum(array_column($items, 'amount'))) {
            $sure[] = 0.0;
        }
        $all = [...$sure, ...$itemsSure];
        $everything = implode("\n", array_column($lines, 'text'));

        return [
            'merchant' => self::merchant($lines),
            'country' => null,
            'currency' => match (true) {
                (bool) preg_match('/\bRM\s?\d|\(RM\)|\bRM\b|\bMYR\b|\bsdn\b|\bbhd\b|\bSST\b|malaysia|kuala lumpur|selangor|johor|penang/i', $everything) => 'MYR',
                (bool) preg_match('/\bSGD\b|S\$|singapore|\bpte\b/i', $everything) => 'SGD',
                default => null,
            },
            'total' => end($totals) ?: null,
            'items' => $items,
            'charges' => $charges,
            'sure' => $all === [] ? 0.0 : min($all),
        ];
    }

    /** @return array{list<array<string, mixed>>, list<float>} */
    private static function items(array $rows): array
    {
        // "7 Up" is a drink, not seven of something, unless most of the lines start with a number.
        $counted = count(array_filter($rows, fn ($r) => preg_match('/^(\d{1,2}|[lI|])\s+\S/', $r['label'])));
        $counts = $counted * 2 > count($rows);
        $items = $sure = [];
        foreach ($rows as $row) {
            // An empty discount column stands between the price and the amount.
            $label = (string) preg_replace('/\s0[.,]\s?00$/', '', $row['label']);
            $total = (int) round((float) $row['amount'] * 100);
            $quantity = null;
            $unit = null;
            // Columns between the name and the amount: "2 5.00", "2 x 5.00", "2 @ RM5.00" or "5.00 2".
            $price = '(?:RM|\$)?\s?(\d{1,5}[.,]\d{2})';
            if (preg_match('/^(.*?)\s*\b(\d{1,2})(?:[.,]0{1,3})?\s*(?:[a-z]{2,4}\s)?\s*[x×*@]?\s*@?\s*'.$price.'\s*(?:[A-Z]{1,2})?$/iu', $label, $m)
                && self::times($m[2], $m[3], $total)) {
                [$label, $quantity] = [$m[1], (int) $m[2]];
            } elseif (preg_match('/^(.*?)\s*'.$price.'\s*[x×*]?\s*(\d{1,2})(?:[.,]0{1,3})?\s*[x×]?$/iu', $label, $m) && self::times($m[3], $m[2], $total)) {
                [$label, $quantity] = [$m[1], (int) $m[3]];
            } elseif (preg_match('/^(.*?)\s+'.$price.'$/iu', $label, $m)) {
                [$label, $unit] = [$m[1], $m[2]];
            }
            if ($quantity === null && preg_match('/^(\d{1,2})\s?[x×]\s*(.*)$/iu', $label, $m)) {
                [$quantity, $label] = [(int) $m[1], $m[2]];
            } elseif ($quantity === null && preg_match('/^(.*?)\s+(?:[x×]\s?(\d{1,2})|(\d{1,2})\s?[x×])$/iu', $label, $m)) {
                [$quantity, $label] = [(int) ($m[2] ?: $m[3]), $m[1]];
            } elseif ($quantity === null && $counts && preg_match('/^(\d{1,2}|[lI|])\s+(.+)$/', $label, $m)) {
                [$quantity, $label] = [max(1, (int) $m[1]), $m[2]];
            }
            if ($unit !== null && $quantity === null) {
                $each = (int) round((float) str_replace(',', '.', $unit) * 100);
                $quantity = $each > 0 && $total % $each === 0 && $total / $each < 100 ? intdiv($total, $each) : null;
            }
            $sure[] = $row['sure'];
            // The name can stand on the line above its numbers.
            if ((self::letters($label) < 3 || preg_match('/^[A-Z-]*\d[\w-]*$/i', trim($label))) && $row['above'] !== null) {
                $label = $row['above']['text'];
                $sure[] = $row['above']['sure'];
            }
            $label = self::tidy($label);
            if (! self::isName($label)) {
                $sure[] = 0.0;
            }
            $items[] = ['name' => $label, 'quantity' => max(1, $quantity ?? 1), 'amount' => $row['amount']];
        }

        return [$items, $sure];
    }

    private static function isName(string $label): bool
    {
        // Stray marks can be read as "ee ee" with full confidence, and "GA06-07" is a code. A price left in the name means unknown columns.
        if (! preg_match('/(?<![\p{L}\d])\p{L}{3,}(?![\p{L}\d])/u', $label) || preg_match('/\d\s?[.,:]\s?\d{2}\b/', $label)) {
            return false;
        }

        // "TCTAI" is a total that was read wrongly, not a dish.
        return levenshtein('total', strtolower((string) preg_replace('/^sub\W*|[^\p{L}].*$/iu', '', $label))) > 2;
    }

    /** Tax is often printed only to say that the prices already include it. The total shows which it is. */
    private static function added(array $items, array $charges, ?string $total): array
    {
        $sum = fn (array $rows) => (int) round(array_sum(array_map(fn ($r) => (float) $r['amount'], $rows)) * 100);
        $untaxed = array_values(array_filter($charges, fn ($c) => ! $c['tax']));
        $goal = (int) round((float) $total * 100);
        if ($sum([...$items, ...$charges]) !== $goal && $sum([...$items, ...$untaxed]) === $goal) {
            $charges = $untaxed;
        }

        return array_map(fn ($c) => ['name' => $c['name'], 'amount' => $c['amount']], $charges);
    }

    private static function times(string $quantity, string $price, int $total): bool
    {
        return (int) $quantity * (int) round((float) str_replace(',', '.', $price) * 100) === $total && $total > 0;
    }

    private static function merchant(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 6) as $line) {
            if (self::letters($line['text']) >= 5 && $line['sure'] >= 60) {
                return self::tidy($line['text']);
            }
        }

        return null;
    }

    private static function tidy(string $name): string
    {
        // Tesseract often takes the T of Teh for an l.
        $name = (string) preg_replace('/\bleh\b/', 'Teh', $name);

        // Tax codes and long product numbers are not part of the name.
        return trim((string) preg_replace(['/\s+/u', '/^\W*(?:[SZ]R\s+)?[!lI|]?\d{6,}\w*\s*[-:]?\s*/u', '/^[^\p{L}\d(]+|[^\p{L}\d)%]+$/u'], [' ', '', ''], $name));
    }

    private static function letters(string $text): int
    {
        return (int) preg_match_all('/\p{L}/u', $text);
    }
}
