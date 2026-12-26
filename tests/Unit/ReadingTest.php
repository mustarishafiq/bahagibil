<?php

namespace Tests\Unit;

use App\Reading\Reading;
use PHPUnit\Framework\TestCase;

class ReadingTest extends TestCase
{
    public function test_the_sample_adds_up_to_its_printed_total(): void
    {
        $reading = Reading::from(json_decode(file_get_contents(__DIR__.'/../../sample/answer.json'), true));
        $lines = [...$reading['items'], ...$reading['charges']];
        $this->assertSame(13040, $reading['bill']['printed_total']);
        $this->assertSame(13040, array_sum(array_column($lines, 'amount')));
        $this->assertSame(4, $reading['items'][3]['quantity']);
    }

    public function test_a_discount_among_the_items_becomes_a_charge(): void
    {
        $reading = Reading::from(['items' => [['name' => 'Laksa', 'quantity' => 1, 'amount' => '9.00'], ['name' => 'Promo', 'quantity' => 1, 'amount' => '-2.00']]]);
        $this->assertCount(1, $reading['items']);
        $this->assertSame(-200, $reading['charges'][0]['amount']);
        $this->assertSame('MYR', $reading['bill']['currency']);
    }

    public function test_nonsense_is_dropped_and_flagged(): void
    {
        $reading = Reading::from(['merchant' => ['x'], 'currency' => 'dollars', 'country' => 'JP', 'total' => 'lots', 'items' => [['name' => null, 'amount' => '1,2,3'], 'what', ['name' => 'Ramen', 'quantity' => -4, 'amount' => '980']], 'charges' => 'none']);
        $this->assertSame('JPY', $reading['bill']['currency']);
        $this->assertNull($reading['bill']['printed_total']);
        $this->assertTrue($reading['bill']['hard_to_read']);
        $this->assertSame([['name' => 'Ramen', 'quantity' => 1, 'amount' => 980, 'is_charge' => false]], $reading['items']);
    }
}
