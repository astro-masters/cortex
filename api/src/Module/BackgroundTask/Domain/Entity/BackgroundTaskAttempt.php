<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Entity;

use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskAttemptState;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskAttemptRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use DomainException;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: BackgroundTaskAttemptRepository::class)]
#[ORM\Table(name: 'background_task_attempt')]
#[ORM\UniqueConstraint(name: 'uniq_background_task_attempt_number', columns: ['task_id', 'number'])]
#[ORM\UniqueConstraint(name: 'uniq_background_task_attempt_message', columns: ['message_id'])]
class BackgroundTaskAttempt
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: BackgroundTask::class, inversedBy: 'attempts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private BackgroundTask $task;

    #[ORM\Column]
    private int $number;

    #[ORM\Column(name: 'message_id', type: 'uuid', unique: true)]
    private Uuid $messageId;

    #[ORM\Column(enumType: BackgroundTaskAttemptState::class)]
    private BackgroundTaskAttemptState $state = BackgroundTaskAttemptState::Queued;

    #[ORM\Column(name: 'error_code', length: 100, nullable: true)]
    private ?string $errorCode = null;

    #[ORM\Column(name: 'error_message', length: 1000, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'started_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $startedAt = null;

    #[ORM\Column(name: 'finished_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $finishedAt = null;

    public function __construct(BackgroundTask $task, int $number, Uuid $messageId)
    {
        $this->id = Uuid::v7();
        $this->task = $task;
        $this->number = $number;
        $this->messageId = $messageId;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function start(): void
    {
        if ($this->state !== BackgroundTaskAttemptState::Queued) {
            throw new DomainException('Запустить можно только попытку в очереди.');
        }
        $this->state = BackgroundTaskAttemptState::Running;
        $this->startedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function succeed(): void
    {
        if ($this->state !== BackgroundTaskAttemptState::Running) {
            throw new DomainException('Завершить можно только выполняемую попытку.');
        }
        $this->state = BackgroundTaskAttemptState::Succeeded;
        $this->finishedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function fail(string $errorCode, string $errorMessage): void
    {
        if (!in_array($this->state, [BackgroundTaskAttemptState::Queued, BackgroundTaskAttemptState::Running], true)) {
            throw new DomainException('Текущую попытку нельзя завершить с ошибкой.');
        }
        $this->state = BackgroundTaskAttemptState::Failed;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->finishedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getTask(): BackgroundTask
    {
        return $this->task;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getMessageId(): Uuid
    {
        return $this->messageId;
    }

    public function getState(): BackgroundTaskAttemptState
    {
        return $this->state;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStartedAt(): ?DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?DateTimeImmutable
    {
        return $this->finishedAt;
    }
}
