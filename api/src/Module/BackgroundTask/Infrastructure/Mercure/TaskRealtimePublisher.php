<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Mercure;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use JsonException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Uid\Uuid;
use Throwable;

final readonly class TaskRealtimePublisher
{
    public function __construct(
        private HubInterface $hub,
        private LoggerInterface $logger,
        #[Autowire(env: 'TASK_TOPIC_BASE')]
        private string $topicBase,
    ) {
    }

    public function publish(BackgroundTask $task): void
    {
        try {
            $this->hub->publish(
                new Update(
                    $this->topic($task),
                    $this->payload($task),
                    true,
                    Uuid::v4()->toRfc4122(),
                    'background-task.updated',
                )
            );
        } catch (Throwable $exception) {
            $this->logger->warning('Не удалось опубликовать обновление фоновой задачи в Mercure.', [
                'taskId' => $task->getId()->toRfc4122(),
                'exception' => $exception,
            ]);
        }
    }

    public function topic(BackgroundTask $task): string
    {
        return rtrim($this->topicBase, '/').'/'.$task->getId()->toRfc4122();
    }

    /** @throws JsonException */
    private function payload(BackgroundTask $task): string
    {
        return json_encode([
            'taskId' => $task->getId()->toRfc4122(),
            'version' => $task->getVersion(),
            'state' => $task->getState()->value,
            'stage' => $task->getStage(),
            'current' => $task->getProgressCurrent(),
            'total' => $task->getProgressTotal(),
            'unit' => $task->getProgressUnit(),
            'messageCode' => $task->getMessageCode(),
            'messageParameters' => $task->getMessageParameters(),
            'errorCode' => $task->getErrorCode(),
        ], JSON_THROW_ON_ERROR);
    }
}
