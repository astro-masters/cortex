<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Exception;

use RuntimeException;

final class IdentityException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $status,
        private readonly string $type,
    ) {
        parent::__construct($message);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
