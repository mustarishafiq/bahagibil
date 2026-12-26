<?php

namespace Tests\Unit;

use App\Splitter;
use PHPUnit\Framework\TestCase;

class SplitterTest extends TestCase
{
    public function test_a_shared_item_and_charges_follow_what_each_person_had(): void
    {
        $shares = Splitter::split(
            [
                ['id' => 1, 'quantity' => 1, 'amount' => 1000, 'picks' => [7 => 1]],
                ['id' => 2, 'quantity' => 1, 'amount' => 3000, 'picks' => [7 => 1, 8 => 1]],
            ],
            [['id' => 3, 'amount' => 400], ['id' => 4, 'amount' => -200]],
        );
        // 7 had RM25 of the RM40, and 8 had RM15.
        $this->assertSame(2500 + 250 - 125, $shares[7]['total']);
        $this->assertSame(1500 + 150 - 75, $shares[8]['total']);
        $this->assertSame(0, $shares[Splitter::NOBODY]['total']);
    }

    public function test_portions_nobody_picked_stay_open_and_extra_people_share(): void
    {
        $glasses = fn (array $picks) => Splitter::split([['id' => 1, 'quantity' => 3, 'amount' => 900, 'picks' => $picks]], []);
        $this->assertSame(300, $glasses([7 => 1])[7]['total']);
        $this->assertSame(600, $glasses([7 => 1])[Splitter::NOBODY]['total']);
        $this->assertSame(225, $glasses([5 => 1, 6 => 1, 7 => 1, 8 => 1])[7]['total']);
    }

    public function test_the_odd_sen_does_not_always_go_to_the_same_person(): void
    {
        $extra = [];
        foreach (range(1, 6) as $line) {
            $extra[] = array_search(34, Splitter::divide(100, [1 => 1, 2 => 1, 3 => 1], $line), true);
        }
        $this->assertCount(3, array_unique($extra));
    }

    public function test_shares_always_add_up_to_the_bill(): void
    {
        mt_srand(2026);
        for ($round = 0; $round < 3000; $round++) {
            $items = $charges = [];
            foreach (range(1, mt_rand(1, 12)) as $id) {
                $picks = [];
                foreach (range(1, 9) as $person) {
                    if (mt_rand(0, 2) === 0) {
                        $picks[$person] = mt_rand(1, 3);
                    }
                }
                $items[] = ['id' => $id, 'quantity' => mt_rand(1, 6), 'amount' => mt_rand(0, 20000), 'picks' => $picks];
            }
            foreach (range(20, 20 + mt_rand(0, 3)) as $id) {
                $charges[] = ['id' => $id, 'amount' => mt_rand(-900, 3000)];
            }
            $shares = Splitter::split($items, $charges);
            $bill = array_sum(array_column($items, 'amount')) + array_sum(array_column($charges, 'amount'));
            $this->assertSame($bill, array_sum(array_column($shares, 'total')));
            foreach ($shares as $share) {
                $this->assertSame($share['total'], array_sum($share['lines']));
            }
        }
    }
}
