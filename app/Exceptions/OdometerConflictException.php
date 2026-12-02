<?php

namespace App\Exceptions;

use RuntimeException;

class OdometerConflictException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $currentOdometerKm,
        public readonly int $submittedKm
    ) {
        parent::__construct($message, 409);
    }
}
