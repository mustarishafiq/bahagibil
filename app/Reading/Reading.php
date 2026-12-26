<?php

namespace App\Reading;

use App\Money;
use Illuminate\Support\Str;

/** Turns a model's answer into lines for a bill. Anything unclear is dropped, and the total check then shows it. */
final class Reading
{
    /** @return array{bill: array<string, mixed>, items: list<array<string, mixed>>, charges: list<array<string, mixed>>} */
    public static function from(array $raw): array
    {
        $text = fn (mixed $value) => is_string($value) ? trim($value) : '';
        $currency = strtoupper($text($raw['currency'] ?? null));
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = Money::ofCountry(strtoupper($text($raw['country'] ?? null))) ?? 'MYR';
        }
        $dropped = false;
        $lines = function (mixed $rows, bool $charges) use ($text, $currency, &$dropped): array {
            $clean = [];
            foreach (is_array($rows) ? $rows : [] as $row) {
                $amount = Money::toMinor($text($row['amount'] ?? null), $currency);
                if ($amount === null || abs($amount) > 100_000_000) {
                    $dropped = true;
                } elseif ($amount !== 0) {
                    $clean[] = [
                        'name' => Str::limit($text($row['name'] ?? null), 77, '...') ?: '?',
                        'quantity' => $charges ? 1 : max(1, min(99, (int) ($row['quantity'] ?? 1))),
                        'amount' => $amount,
                        // A discount printed among the items is not something a person can pick.
                        'is_charge' => $charges || $amount < 0,
                    ];
                }
            }

            return array_slice($clean, 0, 100);
        };
        $all = collect([...$lines($raw['items'] ?? [], false), ...$lines($raw['charges'] ?? [], true)]);

        return [
            'bill' => [
                'merchant' => Str::limit($text($raw['merchant'] ?? null), 57, '...'),
                'currency' => $currency,
                'printed_total' => Money::toMinor($text($raw['total'] ?? null), $currency),
                'hard_to_read' => $dropped || ($raw['hard_to_read'] ?? false) === true,
            ],
            'items' => $all->where('is_charge', false)->values()->all(),
            'charges' => $all->where('is_charge', true)->values()->all(),
        ];
    }
}
