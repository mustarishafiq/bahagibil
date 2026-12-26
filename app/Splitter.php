<?php

namespace App;

/**
 * Works out who owes what, in whole sen. Every line is divided so that its parts add up to exactly
 * that line, so everyone's shares plus what nobody picked always equal the bill.
 */
final class Splitter
{
    /** The key for the part of a line that nobody has picked. */
    public const NOBODY = 0;

    /**
     * @param  list<array{id: int, quantity: int, amount: int, picks: array<int, int>}>  $items  picks: person id => portions
     * @param  list<array{id: int, amount: int}>  $charges
     * @return array<int, array{total: int, lines: array<int, int>}> by person id, and NOBODY
     */
    public static function split(array $items, array $charges): array
    {
        $shares = [self::NOBODY => ['total' => 0, 'lines' => []]];
        $give = function (int $line, array $parts) use (&$shares): void {
            foreach ($parts as $person => $amount) {
                $shares[$person] ??= ['total' => 0, 'lines' => []];
                $shares[$person]['total'] += $amount;
                $shares[$person]['lines'][$line] = $amount;
            }
        };

        foreach ($items as $item) {
            $weights = array_filter($item['picks']);
            // Three glasses with two picked leave one over. Four people on three glasses pay a quarter each.
            $left = $item['quantity'] - array_sum($weights);
            if ($left > 0) {
                $weights[self::NOBODY] = $left;
            }
            $give($item['id'], self::divide($item['amount'], $weights, $item['id']));
        }

        $food = array_filter(array_map(fn (array $share) => max(0, $share['total']), $shares));
        foreach ($charges as $charge) {
            $give($charge['id'], self::divide($charge['amount'], $food ?: [self::NOBODY => 1], $charge['id']));
        }

        return $shares;
    }

    /**
     * Divides by weight. Sen that do not divide go to the largest remainders. Equal remainders take
     * turns, starting at a different person on each line, so the same person is not always the one to pay.
     *
     * @param  non-empty-array<int, int>  $weights
     * @return array<int, int>
     */
    public static function divide(int $amount, array $weights, int $turn = 0): array
    {
        ksort($weights);
        $all = array_sum($weights);
        $sign = $amount < 0 ? -1 : 1;
        $amount = abs($amount);
        $parts = $order = [];
        $count = count($weights);
        foreach (array_keys($weights) as $i => $person) {
            $exact = $amount * $weights[$person];
            $parts[$person] = intdiv($exact, $all);
            $order[] = [-($exact % $all), ($i + $turn) % $count, $person];
        }
        sort($order);
        foreach (array_slice($order, 0, $amount - array_sum($parts)) as [, , $person]) {
            $parts[$person]++;
        }

        return array_map(fn (int $part) => $sign * $part, $parts);
    }
}
