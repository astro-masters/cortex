<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Contract;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AutoconfigureTag('cortex.background_task.retry_message_factory')]
interface RetryMessageFactoryInterface
{
    public function supports(string $taskType): bool;

    public function create(BackgroundTask $task, Uuid $messageId): TaskAwareMessageInterface;
}
