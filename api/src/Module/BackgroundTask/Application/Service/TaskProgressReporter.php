<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use Cortex\Shared\Application\Task\TaskProgressReporterInterface;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\Uid\Uuid;

final readonly class TaskProgressReporter implements TaskProgressReporterInterface
{
    public function __construct(
        private BackgroundTaskRepository $tasks,
        private EntityManagerInterface $entityManager,
        private TaskRealtimePublisher $realtime,
    ) {
    }

    public function report(
        string $taskId,
        string $stage,
        int $current,
        ?int $total = null,
        ?string $unit = null,
        ?string $messageCode = null,
        array $messageParameters = [],
    ): void {
        $task = $this->task($taskId);
        $this->entityManager->wrapInTransaction(function () use ($task, $stage, $current, $total, $unit, $messageCode, $messageParameters): void {
            $task->reportProgress($stage, $current, $total, $unit, $messageCode, $messageParameters);
            $this->entityManager->flush();
        });
        $this->realtime->publish($task);
    }

    private function task(string $taskId): BackgroundTask
    {
        $task = Uuid::isValid($taskId) ? $this->tasks->find(Uuid::fromString($taskId)) : null;
        if (!$task instanceof BackgroundTask) {
            throw new LogicException('Фоновая задача не найдена.');
        }

        return $task;
    }

    public function waitForConfirmation(
        string $taskId,
        string $stage,
        ?string $messageCode = null,
        array $messageParameters = [],
    ): void {
        $task = $this->task($taskId);
        $this->entityManager->wrapInTransaction(function () use ($task, $stage, $messageCode, $messageParameters): void {
            $task->waitForUser($stage, $messageCode, $messageParameters);
            $this->entityManager->flush();
        });
        $this->realtime->publish($task);
    }
}
