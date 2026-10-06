<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Application\Contract\RetryMessageFactoryInterface;
use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class RetryMessageFactoryRegistry
{
    /** @param iterable<RetryMessageFactoryInterface> $factories */
    public function __construct(
        #[AutowireIterator('cortex.background_task.retry_message_factory')]
        private iterable $factories,
    ) {
    }

    public function create(BackgroundTask $task, Uuid $messageId): TaskAwareMessageInterface
    {
        foreach ($this->factories as $factory) {
            if ($factory->supports($task->getType())) {
                return $factory->create($task, $messageId);
            }
        }

        throw new BackgroundTaskException(
            'Для этого типа задачи повтор пока не поддерживается.',
            Response::HTTP_CONFLICT,
            'background_task_retry_not_supported',
        );
    }
}
