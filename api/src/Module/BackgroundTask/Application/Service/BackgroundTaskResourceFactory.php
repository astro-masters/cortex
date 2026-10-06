<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Api\Resource\BackgroundTaskResource;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTaskAttempt;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;

final readonly class BackgroundTaskResourceFactory
{
    public function __construct(private TaskRealtimePublisher $realtime)
    {
    }

    public function create(BackgroundTask $task): BackgroundTaskResource
    {
        return new BackgroundTaskResource(
            $task->getId()->toRfc4122(),
            $task->getType(),
            $task->getState()->value,
            $task->getConfirmationMode()->value,
            $task->getStage(),
            $task->getProgressCurrent(),
            $task->getProgressTotal(),
            $task->getProgressUnit(),
            $task->getMessageCode(),
            $task->getMessageParameters(),
            $task->getErrorCode(),
            $task->getErrorMessage(),
            $task->getResourceType(),
            $task->getResourceId()?->toRfc4122(),
            $task->getResultType(),
            $task->getResultId()?->toRfc4122(),
            $task->getRequestedBy()?->getId()->toRfc4122(),
            $task->getVersion(),
            $this->realtime->topic($task),
            $task->getCreatedAt()->toIso8601String(),
            $task->getStartedAt()?->toIso8601String(),
            $task->getHeartbeatAt()?->toIso8601String(),
            $task->getFinishedAt()?->toIso8601String(),
            array_values(array_map(
                static fn (BackgroundTaskAttempt $attempt): array => [
                    'id' => $attempt->getId()->toRfc4122(),
                    'number' => $attempt->getNumber(),
                    'messageId' => $attempt->getMessageId()->toRfc4122(),
                    'state' => $attempt->getState()->value,
                    'errorCode' => $attempt->getErrorCode(),
                    'errorMessage' => $attempt->getErrorMessage(),
                    'createdAt' => $attempt->getCreatedAt()->toIso8601String(),
                    'startedAt' => $attempt->getStartedAt()?->toIso8601String(),
                    'finishedAt' => $attempt->getFinishedAt()?->toIso8601String(),
                ],
                $task->getAttempts()->toArray(),
            )),
        );
    }
}
