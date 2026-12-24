<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Exception;

use Cortex\Shared\Api\Exception\ApiExceptionInterface;
use RuntimeException;
use Throwable;

class FileStorageException extends RuntimeException implements ApiExceptionInterface
{
    public function __construct(
        string $message,
        private readonly int $status,
        private readonly string $type,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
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
