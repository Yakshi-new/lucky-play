<?php

namespace App\Modules\Wallet\Exceptions;

use RuntimeException;

class InsufficientBalanceException extends RuntimeException
{
    public function __construct(
        public readonly bool $isGuest,
        public readonly int $currentBalance,
        public readonly int $requiredAmount,
        string $message = 'Insufficient Lucky Coins balance.',
    ) {
        parent::__construct($message);
    }
}
