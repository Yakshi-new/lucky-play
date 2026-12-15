<?php

namespace App\Modules\Games\Exceptions;

use RuntimeException;

class RoundLockedException extends RuntimeException
{
    public function __construct(string $message = 'This round is locked and no longer accepting predictions.')
    {
        parent::__construct($message);
    }
}
