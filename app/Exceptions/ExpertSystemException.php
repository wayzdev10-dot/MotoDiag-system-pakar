<?php

namespace App\Exceptions;

use RuntimeException;

class ExpertSystemException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'EXPERT_SERVICE_UNAVAILABLE',
        public readonly int $httpStatus = 503,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }
}
