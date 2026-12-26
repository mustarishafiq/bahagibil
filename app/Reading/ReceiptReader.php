<?php

namespace App\Reading;

interface ReceiptReader
{
    /**
     * @return array<string, mixed> the model's answer, not yet trusted
     *
     * @throws ReadingFailed
     */
    public function read(string $path): array;
}
