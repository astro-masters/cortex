<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Message;

use Cortex\Shared\Application\Message\TaskAwareMessageInterface;

final readonly class QueueProbeMessage implements TaskAwareMessageInterface
{
    public function __construct(
        private string $taskId,
        private string $messageId,
    ) {
    }

    public function taskId(): string
    {
        return $this->taskId;
    }

    public function messageId(): string
    {
        return $this->messageId;
    }
}
