<?php

namespace App;

/** Something the person can put right. The message is a code that resources/js/words.js turns into a sentence. */
class Oops extends \RuntimeException
{
    public function __construct(string $code, public readonly int $status = 422)
    {
        parent::__construct($code);
    }
}
