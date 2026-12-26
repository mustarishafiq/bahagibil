<?php

namespace App\Reading;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ExceptionInterface;

/**
 * Reads the photo on this server with Tesseract. It is free, and the photo goes nowhere.
 *
 * Faded and dotted print is easily misread, so the photo is read four times, each time prepared differently.
 * A reading counts as proven when its lines add up to the printed total and every name is clear.
 */
final class TesseractReader implements ReceiptReader
{
    /** Size of each copy, and whether it is softened. Softening joins the dots of a thermal printer. */
    private const COPIES = [[1.0, false], [1.0, true], [1.6, false], [.65, false]];

    private const SURE_ENOUGH = 70;

    public function read(string $path): array
    {
        $files = [];
        try {
            foreach (self::COPIES as [$size, $soft]) {
                $files[] = self::copy($path, $size, $soft);
            }
            $results = Process::pool(function (Pool $pool) use ($files) {
                foreach ($files as $file) {
                    $pool->timeout(25)->env(['OMP_THREAD_LIMIT' => '1'])->command(['tesseract', $file, 'stdout', '-l', 'eng+msa', '--psm', '6', 'tsv']);
                }
            })->start()->wait();
            $texts = $results->collect()->filter->successful()->map->output()->all();
        } catch (ExceptionInterface|ProcessTimedOutException $e) {
            throw new ReadingFailed('Tesseract did not finish', previous: $e);
        } finally {
            array_map('unlink', $files);
        }
        if ($texts === []) {
            throw new ReadingFailed('Tesseract is not installed, or could not open the photo');
        }

        return self::best(array_map(fn (string $tsv) => ReceiptText::parse(self::lines($tsv)), array_values($texts)))
            ?? throw new ReadingFailed('Tesseract found no items');
    }

    /** The proven reading with the clearest names. Without one, the reading that comes closest to its total. */
    public static function best(array $answers): ?array
    {
        $best = null;
        $score = null;
        foreach ($answers as $answer) {
            $reading = Reading::from($answer);
            $total = $reading['bill']['printed_total'];
            if ($reading['items'] === []) {
                continue;
            }
            $gap = $total ? abs($total - array_sum(array_column([...$reading['items'], ...$reading['charges']], 'amount'))) : PHP_INT_MAX;
            // Without a printed currency, the amounts could be in any.
            $proven = $gap === 0 && $answer['currency'] !== null && $answer['sure'] >= self::SURE_ENOUGH;
            $rank = [$proven, -$gap, $answer['sure'], count($reading['items'])];
            if ($score === null || $rank > $score) {
                [$best, $score] = [[...$answer, 'proven' => $proven, 'hard_to_read' => ! $proven], $rank];
            }
        }

        return $best;
    }

    /** @return list<array{text: string, sure: float}> */
    private static function lines(string $tsv): array
    {
        $lines = [];
        foreach (explode("\n", $tsv) as $row) {
            // level, page, block, paragraph, line, word, left, top, width, height, confidence, text
            $cells = explode("\t", $row);
            if ($cells[0] === '5' && trim($cells[11] ?? '') !== '') {
                $line = &$lines["$cells[2]-$cells[3]-$cells[4]"];
                $line['text'] = isset($line['text']) ? "{$line['text']} $cells[11]" : $cells[11];
                // The total proves the numbers. Only words need to be sure.
                $line['sure'] = min($line['sure'] ?? 100.0, preg_match_all('/\p{L}/u', $cells[11]) >= 3 ? (float) $cells[10] : 100.0);
                unset($line);
            }
        }

        return array_values($lines);
    }

    private static function copy(string $path, float $size, bool $soft): string
    {
        $image = @imagecreatefromjpeg($path) ?: throw new ReadingFailed('The photo could not be opened');
        if ($size !== 1.0) {
            $image = imagescale($image, max(1, (int) (imagesx($image) * $size)), -1, IMG_BICUBIC);
        }
        if ($soft) {
            imagefilter($image, IMG_FILTER_GRAYSCALE);
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        }
        $file = (string) tempnam(sys_get_temp_dir(), 'receipt');
        imagepng($image, $file, 1);

        return $file;
    }
}
