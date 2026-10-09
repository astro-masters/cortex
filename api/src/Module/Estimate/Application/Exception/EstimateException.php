<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Exception;

use RuntimeException;

class EstimateException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly string $errorCode = 'estimate_invalid'
    ) {
        parent::__construct($message);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
