<?php

namespace App\Reading;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Reads for free on this server, and asks the AI only when that reading cannot be proven. */
final class FreeFirstReader implements ReceiptReader
{
    /** @param  ?ReceiptReader  $ai  null when no key is set */
    public function __construct(private readonly ReceiptReader $free, private readonly ?ReceiptReader $ai, private readonly int $aiReadsPerDay) {}

    public function read(string $path): array
    {
        $draft = null;
        try {
            $draft = $this->free->read($path);
        } catch (ReadingFailed $e) {
            Log::info("Free reading failed: {$e->getMessage()}");
        }
        if ($draft['proven'] ?? false) {
            Log::info('Receipt read for free');

            return $draft;
        }
        try {
            if ($this->ai === null) {
                throw new ReadingFailed('OPENROUTER_API_KEY is not set');
            }
            $this->count();
            $answer = $this->ai->read($path);
            Log::info('Receipt read by AI');

            return $answer;
        } catch (ReadingFailed $e) {
            // A draft with mistakes still saves typing. The page says that it needs checking.
            if ($draft === null) {
                throw $e;
            }
            Log::warning("Receipt needs checking, AI not used: {$e->getMessage()}");

            return $draft;
        }
    }

    private function count(): void
    {
        $counter = 'reads-'.now()->toDateString();
        Cache::add($counter, 0, now()->addDays(2));
        if (Cache::increment($counter) > $this->aiReadsPerDay) {
            throw new ReadingFailed('READS_PER_DAY is used up');
        }
    }
}
