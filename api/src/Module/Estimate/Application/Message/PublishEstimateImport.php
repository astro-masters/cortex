<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Message;

use Cortex\Shared\Application\Message\TaskAwareMessageInterface;

final readonly class PublishEstimateImport implements TaskAwareMessageInterface
{
    public function __construct(private string $taskId, private string $messageId, private string $importId)
    {
    }

    public function taskId(): string
    {
        return $this->taskId;
    }

    public function messageId(): string
    {
        return $this->messageId;
    }

    public function importId(): string
    {
        return $this->importId;
    }
}
