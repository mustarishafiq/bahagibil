<?php

namespace Tests\Feature;

use App\Reading\FreeFirstReader;
use App\Reading\Reading;
use App\Reading\ReadingFailed;
use App\Reading\ReceiptReader;
use App\Reading\ReceiptText;
use App\Reading\TesseractReader;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class FreeReadingTest extends TestCase
{
    /** @return array<string, mixed> the best answer from the printed text, as the reader would give it */
    private function text(string $text, float $sure = 95): array
    {
        return TesseractReader::best([ReceiptText::parse(array_map(fn ($line) => ['text' => $line, 'sure' => $sure], explode("\n", $text)))]);
    }

    /** @return list<array{int, string, int}> */
    private function items(array $answer): array
    {
        return array_map(fn ($i) => [$i['quantity'], $i['name'], $i['amount']], Reading::from($answer)['items']);
    }

    private function reader(array|string $answer): ReceiptReader
    {
        return new class($answer) implements ReceiptReader
        {
            public int $times = 0;

            public function __construct(private array|string $answer) {}

            public function read(string $path): array
            {
                $this->times++;

                return is_array($this->answer) ? $this->answer : throw new ReadingFailed($this->answer);
            }
        };
    }

    public function test_the_sample_photo_is_read_without_ai(): void
    {
        if (! Process::run(['tesseract', '--version'])->successful()) {
            $this->markTestSkipped('Tesseract is not installed');
        }
        $answer = (new TesseractReader)->read(base_path('sample/receipt.jpg'));
        $right = Reading::from(json_decode(file_get_contents(base_path('sample/answer.json')), true));
        $this->assertTrue($answer['proven']);
        $this->assertSame($right, Reading::from($answer));
    }

    public function test_common_ways_to_print_quantities(): void
    {
        $answer = $this->text("KEDAI KOPI AH SENG SDN BHD\nTable: 5\n1x Teh Ais 3.50 3.50 SR\nNasi Lemak 2 x 6.00 12.00\nRoti Canai\n3 1.50 4.50\n7 Up Can 2.80\nTotal RM 22.80\nCash 50.00\nChange 27.20");
        $this->assertTrue($answer['proven']);
        $this->assertSame([[1, 'Teh Ais', 350], [2, 'Nasi Lemak', 1200], [3, 'Roti Canai', 450], [1, '7 Up Can', 280]], $this->items($answer));
    }

    public function test_tax_that_is_already_in_the_prices_is_not_added_again(): void
    {
        $this->assertSame([], $this->text("Laksa 10.60\nSST 6% 0.60\nTotal RM 10.60")['charges']);
        $this->assertSame('SST 6%', $this->text("Laksa 10.00\nSST 6% 0.60\nTotal RM 10.60")['charges'][0]['name']);
        $answer = $this->text("Laksa RM10.00\nSubtotal 10.00\nLess Discount 1.00\nService Charge 10% 0.90\nTotal 9.90\nRounding 0.02\nTotal Rounded 9.92\nCash 10.00");
        $this->assertTrue($answer['proven']);
        $this->assertSame([-100, 90, 2], array_column(Reading::from($answer)['charges'], 'amount'));
    }

    public function test_a_reading_is_not_proven_when_anything_is_off(): void
    {
        $this->assertTrue($this->text("Laksa RM10.00\nTotal 10.00")['proven']);
        $this->assertFalse($this->text("Laksa RM10.00\nTotal 16.00")['proven'], 'the sum is wrong');
        $this->assertFalse($this->text("Laksa RM10.00\nTotal 10.00", 40)['proven'], 'the names are unclear');
        $this->assertFalse($this->text("ee ee RM10.00\nTotal 10.00")['proven'], 'the name is not a word');
        $this->assertFalse($this->text("Laksa 10.00\nTotal 10.00")['proven'], 'the currency is not printed');
        $this->assertFalse($this->text("Laksa RM4.00\nTotak 6.00\nTotal 10.00")['proven'], 'a total is not a dish');
        $this->assertFalse($this->text("Bread RM10.00\nTotal 10.00\nCake 5.00\nT0TA! PAYABL 15.00")['proven'], 'the total is of one part only');
        $this->assertFalse($this->text("Ticket RM5.00\nAnount incl GST 5.00\nTotal 10.00")['proven'], 'tax is never that high');
        $this->assertFalse($this->text('Laksa RM10.00')['proven'], 'there is no total');
    }

    public function test_ai_is_only_asked_when_the_free_reading_is_not_proven(): void
    {
        $free = ['items' => [], 'proven' => true];
        $draft = ['items' => [], 'proven' => false];
        $ai = $this->reader(['by' => 'ai']);
        $this->assertSame($free, (new FreeFirstReader($this->reader($free), $ai, 9))->read('x'));
        $this->assertSame(0, $ai->times);
        $this->assertSame(['by' => 'ai'], (new FreeFirstReader($this->reader($draft), $ai, 9))->read('x'));
        $this->assertSame(['by' => 'ai'], (new FreeFirstReader($this->reader('failed'), $ai, 9))->read('x'));
        // Without AI, the draft is better than an empty page.
        $this->assertSame($draft, (new FreeFirstReader($this->reader($draft), null, 9))->read('x'));
        $this->assertSame($draft, (new FreeFirstReader($this->reader($draft), $this->reader('down'), 9))->read('x'));
        $this->expectException(ReadingFailed::class);
        (new FreeFirstReader($this->reader('failed'), null, 9))->read('x');
    }

    public function test_ai_stops_at_the_daily_limit(): void
    {
        $ai = $this->reader(['by' => 'ai']);
        $reader = new FreeFirstReader($this->reader(['proven' => false]), $ai, 1);
        $this->assertSame(['by' => 'ai'], $reader->read('x'));
        $this->assertSame(['proven' => false], $reader->read('x'));
        $this->assertSame(1, $ai->times);
    }
}
