<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Exception;

use Cortex\Shared\Api\Exception\ApiExceptionInterface;
use RuntimeException;

final class BackgroundTaskException extends RuntimeException implements ApiExceptionInterface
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
