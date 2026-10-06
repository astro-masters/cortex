<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTaskAttempt;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskAttemptState;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskAttemptRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\Uid\Uuid;

final readonly class BackgroundTaskLifecycle
{
    public function __construct(
        private BackgroundTaskAttemptRepository $attempts,
        private EntityManagerInterface $entityManager,
        private TaskRealtimePublisher $realtime,
    ) {
    }

    public function start(TaskAwareMessageInterface $message): bool
    {
        $task = null;
        $shouldHandle = $this->entityManager->wrapInTransaction(function () use ($message, &$task): bool {
            [$task, $attempt] = $this->resolve($message);
            if ($task->getState() === BackgroundTaskState::Running
                && $attempt->getState() === BackgroundTaskAttemptState::Running) {
                return true;
            }
            if ($task->getState() !== BackgroundTaskState::Queued
                || $attempt->getState() !== BackgroundTaskAttemptState::Queued) {
                return false;
            }

            $task->start();
            $attempt->start();
            $this->entityManager->flush();

            return true;
        });

        if ($task instanceof BackgroundTask) {
            $this->realtime->publish($task);
        }

        return $shouldHandle;
    }

    public function complete(TaskAwareMessageInterface $message): void
    {
        $task = null;
        $this->entityManager->wrapInTransaction(function () use ($message, &$task): void {
            [$task, $attempt] = $this->resolve($message);
            if ($attempt->getState() === BackgroundTaskAttemptState::Running) {
                $attempt->succeed();
            }
            if ($task->getState() === BackgroundTaskState::Running) {
                $task->succeed();
            }
            $this->entityManager->flush();
        });

        if ($task instanceof BackgroundTask) {
            $this->realtime->publish($task);
        }
    }

    public function fail(
        TaskAwareMessageInterface $message,
        string $errorCode = 'background_task_internal_error',
        string $errorMessage = 'Внутренняя ошибка обработки фоновой задачи.',
    ): void
    {
        $task = null;
        $this->entityManager->wrapInTransaction(function () use ($message, $errorCode, $errorMessage, &$task): void {
            [$task, $attempt] = $this->resolve($message);
            if (in_array($attempt->getState(), [BackgroundTaskAttemptState::Queued, BackgroundTaskAttemptState::Running], true)) {
                $attempt->fail($errorCode, $errorMessage);
            }
            if (in_array($task->getState(), [BackgroundTaskState::Queued, BackgroundTaskState::Running], true)) {
                $task->fail($errorCode, $errorMessage);
            }
            $this->entityManager->flush();
        });

        if ($task instanceof BackgroundTask) {
            $this->realtime->publish($task);
        }
    }

    /** @return array{BackgroundTask, BackgroundTaskAttempt} */
    private function resolve(TaskAwareMessageInterface $message): array
    {
        if (!Uuid::isValid($message->messageId()) || !Uuid::isValid($message->taskId())) {
            throw new LogicException('Сообщение содержит некорректные идентификаторы фоновой задачи.');
        }

        $attempt = $this->attempts->findByMessageId(Uuid::fromString($message->messageId()));
        if (!$attempt instanceof BackgroundTaskAttempt
            || $attempt->getTask()->getId()->toRfc4122() !== $message->taskId()) {
            throw new LogicException('Попытка фоновой задачи для сообщения не найдена.');
        }

        return [$attempt->getTask(), $attempt];
    }
}
