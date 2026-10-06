<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class RetryBackgroundTaskService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RetryMessageFactoryRegistry $factories,
        private BackgroundTaskManager $tasks,
    ) {
    }

    public function retry(BackgroundTask $task): void
    {
        if ($task->getState() !== BackgroundTaskState::Failed) {
            throw new BackgroundTaskException(
                'Повторить можно только задачу, завершившуюся с ошибкой.',
                Response::HTTP_CONFLICT,
                'background_task_not_failed',
            );
        }

        $this->entityManager->wrapInTransaction(function () use ($task): void {
            $messageId = Uuid::v7();
            $message = $this->factories->create($task, $messageId);
            $task->prepareRetry();
            $this->tasks->enqueue($task, $message);
            $this->entityManager->flush();
        });
    }
}
