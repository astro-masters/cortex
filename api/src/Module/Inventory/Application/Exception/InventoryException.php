<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Exception;

use Cortex\Shared\Api\Exception\ApiExceptionInterface;
use RuntimeException;

final class InventoryException extends RuntimeException implements ApiExceptionInterface
{
    public function __construct(string $message, private readonly int $status, private readonly string $type, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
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
