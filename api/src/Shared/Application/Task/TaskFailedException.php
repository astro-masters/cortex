<?php

declare(strict_types=1);

namespace Cortex\Shared\Application\Task;

use RuntimeException;

final class TaskFailedException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        private readonly string $publicMessage,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($publicMessage, previous: $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getPublicMessage(): string
    {
        return $this->publicMessage;
    }
}
