<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class BackgroundTaskManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OutboxPublisher $outbox,
    ) {
    }

    public function create(
        string $type,
        ConfirmationMode $confirmationMode,
        ?User $requestedBy = null,
        ?string $resourceType = null,
        ?Uuid $resourceId = null,
    ): BackgroundTask {
        $task = new BackgroundTask($type, $confirmationMode, $requestedBy, $resourceType, $resourceId);
        $this->entityManager->persist($task);

        return $task;
    }

    public function enqueue(BackgroundTask $task, TaskAwareMessageInterface $message): void
    {
        if ($message->taskId() !== $task->getId()->toRfc4122()) {
            throw new BackgroundTaskException(
                'Сообщение относится к другой фоновой задаче.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'background_task_message_mismatch',
            );
        }
        if (!Uuid::isValid($message->messageId())) {
            throw new BackgroundTaskException(
                'Сообщение содержит некорректный идентификатор.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'background_task_message_id_invalid',
            );
        }

        $task->addAttempt(Uuid::fromString($message->messageId()));
        $this->outbox->enqueue($message);
    }

    public function continueAfterConfirmation(BackgroundTask $task, TaskAwareMessageInterface $message): void
    {
        $task->continueAfterConfirmation();
        $this->enqueue($task, $message);
    }
}
