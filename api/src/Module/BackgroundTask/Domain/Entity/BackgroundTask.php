<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Entity;

use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use DomainException;
use SortDirection;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: BackgroundTaskRepository::class)]
#[ORM\Table(name: 'background_task')]
#[ORM\Index(name: 'idx_background_task_requester', columns: ['requested_by_id'])]
#[ORM\Index(name: 'idx_background_task_state_created', columns: ['state', 'created_at'])]
class BackgroundTask
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100)]
    private string $type;

    #[ORM\Column(enumType: BackgroundTaskState::class)]
    private BackgroundTaskState $state = BackgroundTaskState::Queued;

    #[ORM\Column(name: 'confirmation_mode', enumType: ConfirmationMode::class)]
    private ConfirmationMode $confirmationMode;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'requested_by_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $requestedBy;

    #[ORM\Column(name: 'resource_type', length: 100, nullable: true)]
    private ?string $resourceType;

    #[ORM\Column(name: 'resource_id', type: 'uuid', nullable: true)]
    private ?Uuid $resourceId;

    #[ORM\Column(name: 'result_type', length: 100, nullable: true)]
    private ?string $resultType = null;

    #[ORM\Column(name: 'result_id', type: 'uuid', nullable: true)]
    private ?Uuid $resultId = null;

    #[ORM\Column(length: 100)]
    private string $stage = 'queued';

    #[ORM\Column(name: 'progress_current')]
    private int $progressCurrent = 0;

    #[ORM\Column(name: 'progress_total', nullable: true)]
    private ?int $progressTotal = null;

    #[ORM\Column(name: 'progress_unit', length: 50, nullable: true)]
    private ?string $progressUnit = null;

    #[ORM\Column(name: 'message_code', length: 150, nullable: true)]
    private ?string $messageCode = null;

    /** @var array<string, scalar|null> */
    #[ORM\Column(name: 'message_parameters', type: 'json')]
    private array $messageParameters = [];

    #[ORM\Column(name: 'error_code', length: 100, nullable: true)]
    private ?string $errorCode = null;

    #[ORM\Column(name: 'error_message', length: 1000, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'started_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $startedAt = null;

    #[ORM\Column(name: 'heartbeat_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $heartbeatAt = null;

    #[ORM\Column(name: 'finished_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $finishedAt = null;

    #[ORM\Version]
    #[ORM\Column(type: 'integer')]
    private int $version = 1;

    /** @var Collection<int, BackgroundTaskAttempt> */
    #[ORM\OneToMany(targetEntity: BackgroundTaskAttempt::class, mappedBy: 'task', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['number' => SortDirection::Ascending])]
    private Collection $attempts;

    public function __construct(
        string $type,
        ConfirmationMode $confirmationMode,
        ?User $requestedBy = null,
        ?string $resourceType = null,
        ?Uuid $resourceId = null,
    ) {
        $this->id = Uuid::v7();
        $this->type = $type;
        $this->confirmationMode = $confirmationMode;
        $this->requestedBy = $requestedBy;
        $this->resourceType = $resourceType;
        $this->resourceId = $resourceId;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->attempts = new ArrayCollection();
    }

    public function addAttempt(Uuid $messageId): BackgroundTaskAttempt
    {
        if ($this->state !== BackgroundTaskState::Queued) {
            throw new DomainException('Новая попытка разрешена только для задачи в очереди.');
        }

        $attempt = new BackgroundTaskAttempt($this, $this->attempts->count() + 1, $messageId);
        $this->attempts->add($attempt);

        return $attempt;
    }

    public function start(): void
    {
        if ($this->state !== BackgroundTaskState::Queued) {
            throw new DomainException('Запустить можно только задачу в очереди.');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->state = BackgroundTaskState::Running;
        $this->stage = 'running';
        $this->startedAt ??= $now;
        $this->heartbeatAt = $now;
        $this->finishedAt = null;
    }

    /** @param array<string, scalar|null> $messageParameters */
    public function reportProgress(
        string $stage,
        int $current,
        ?int $total,
        ?string $unit,
        ?string $messageCode,
        array $messageParameters,
    ): void {
        if ($this->state !== BackgroundTaskState::Running) {
            throw new DomainException('Прогресс можно обновлять только у выполняемой задачи.');
        }
        if ($current < 0 || ($total !== null && ($total < 0 || $current > $total))) {
            throw new DomainException('Некорректные значения прогресса задачи.');
        }

        $this->stage = $stage;
        $this->progressCurrent = $current;
        $this->progressTotal = $total;
        $this->progressUnit = $unit;
        $this->messageCode = $messageCode;
        $this->messageParameters = $messageParameters;
        $this->heartbeatAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /** @param array<string, scalar|null> $messageParameters */
    public function waitForUser(string $stage, ?string $messageCode, array $messageParameters): void
    {
        if ($this->state !== BackgroundTaskState::Running) {
            throw new DomainException('Ожидать подтверждение может только выполняемая задача.');
        }

        $this->state = BackgroundTaskState::WaitingUser;
        $this->stage = $stage;
        $this->messageCode = $messageCode;
        $this->messageParameters = $messageParameters;
        $this->heartbeatAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function succeed(?string $resultType = null, ?Uuid $resultId = null): void
    {
        if ($this->state !== BackgroundTaskState::Running) {
            throw new DomainException('Завершить можно только выполняемую задачу.');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->state = BackgroundTaskState::Succeeded;
        $this->stage = 'completed';
        $this->resultType = $resultType;
        $this->resultId = $resultId;
        $this->heartbeatAt = $now;
        $this->finishedAt = $now;
    }

    public function fail(string $errorCode, string $errorMessage): void
    {
        if (!in_array($this->state, [BackgroundTaskState::Queued, BackgroundTaskState::Running], true)) {
            throw new DomainException('Текущую задачу нельзя завершить с ошибкой.');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->state = BackgroundTaskState::Failed;
        $this->stage = 'failed';
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->heartbeatAt = $now;
        $this->finishedAt = $now;
    }

    public function cancel(): void
    {
        if (!in_array($this->state, [BackgroundTaskState::WaitingUser, BackgroundTaskState::Failed], true)) {
            throw new DomainException('Отменить можно только завершённую или ожидающую подтверждения задачу.');
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->state = BackgroundTaskState::Cancelled;
        $this->stage = 'cancelled';
        $this->messageCode = 'background_task.cancelled';
        $this->messageParameters = [];
        $this->errorCode = null;
        $this->errorMessage = null;
        $this->heartbeatAt = $now;
        $this->finishedAt = $now;
    }

    public function prepareRetry(): void
    {
        if ($this->state !== BackgroundTaskState::Failed) {
            throw new DomainException('Повторить можно только задачу с ошибкой.');
        }

        $this->state = BackgroundTaskState::Queued;
        $this->stage = 'queued';
        $this->progressCurrent = 0;
        $this->progressTotal = null;
        $this->progressUnit = null;
        $this->messageCode = null;
        $this->messageParameters = [];
        $this->errorCode = null;
        $this->errorMessage = null;
        $this->heartbeatAt = null;
        $this->finishedAt = null;
    }

    public function continueAfterConfirmation(): void
    {
        if ($this->state !== BackgroundTaskState::WaitingUser) {
            throw new DomainException('Продолжить можно только задачу, ожидающую подтверждения.');
        }

        $this->state = BackgroundTaskState::Queued;
        $this->stage = 'queued';
        $this->heartbeatAt = null;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getState(): BackgroundTaskState
    {
        return $this->state;
    }

    public function getConfirmationMode(): ConfirmationMode
    {
        return $this->confirmationMode;
    }

    public function getRequestedBy(): ?User
    {
        return $this->requestedBy;
    }

    public function getResourceType(): ?string
    {
        return $this->resourceType;
    }

    public function getResourceId(): ?Uuid
    {
        return $this->resourceId;
    }

    public function getResultType(): ?string
    {
        return $this->resultType;
    }

    public function getResultId(): ?Uuid
    {
        return $this->resultId;
    }

    public function getStage(): string
    {
        return $this->stage;
    }

    public function getProgressCurrent(): int
    {
        return $this->progressCurrent;
    }

    public function getProgressTotal(): ?int
    {
        return $this->progressTotal;
    }

    public function getProgressUnit(): ?string
    {
        return $this->progressUnit;
    }

    public function getMessageCode(): ?string
    {
        return $this->messageCode;
    }

    /** @return array<string, scalar|null> */
    public function getMessageParameters(): array
    {
        return $this->messageParameters;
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

    public function getHeartbeatAt(): ?DateTimeImmutable
    {
        return $this->heartbeatAt;
    }

    public function getFinishedAt(): ?DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    /** @return Collection<int, BackgroundTaskAttempt> */
    public function getAttempts(): Collection
    {
        return $this->attempts;
    }
}
