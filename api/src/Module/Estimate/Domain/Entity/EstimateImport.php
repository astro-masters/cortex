<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: EstimateImportRepository::class)]
#[ORM\Table(name: 'estimate_import')]
#[ORM\Index(name: 'idx_estimate_import_state', columns: ['state', 'created_at'])]
class EstimateImport
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Estimate::class)]
    #[ORM\JoinColumn(name: 'estimate_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Estimate $estimate;

    #[ORM\ManyToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Contract $contract = null;

    #[ORM\Column(name: 'file_id', type: 'uuid')]
    private Uuid $fileId;

    #[ORM\Column(name: 'file_checksum_sha256', length: 64)]
    private string $fileChecksumSha256;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name;

    #[ORM\Column(enumType: EstimateImportState::class)]
    private EstimateImportState $state = EstimateImportState::Queued;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'requested_by_id', nullable: false, onDelete: 'RESTRICT')]
    private User $requestedBy;

    #[ORM\Column(name: 'task_id', type: 'uuid', unique: true)]
    private Uuid $taskId;

    #[ORM\Column(name: 'rows_count')]
    private int $rowsCount = 0;

    #[ORM\Column(name: 'errors_count')]
    private int $errorsCount = 0;

    #[ORM\Column(name: 'warnings_count')]
    private int $warningsCount = 0;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'published_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $publishedAt = null;

    public function __construct(?Estimate $estimate, Uuid $fileId, string $fileChecksumSha256, ?string $name, User $requestedBy, ?Contract $contract = null)
    {
        $this->id = Uuid::v7();
        $this->estimate = $estimate;
        $this->contract = $contract;
        $this->fileId = $fileId;
        $this->fileChecksumSha256 = $fileChecksumSha256;
        $this->name = $name;
        $this->requestedBy = $requestedBy;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function assignTask(Uuid $taskId): void
    {
        $this->taskId = $taskId;
    }

    public function markPreviewReady(int $rowsCount, int $errorsCount, int $warningsCount): void
    {
        $this->rowsCount = $rowsCount;
        $this->errorsCount = $errorsCount;
        $this->warningsCount = $warningsCount;
        $this->state = EstimateImportState::PreviewReady;
    }

    public function markPublishing(): void
    {
        if ($this->state !== EstimateImportState::PreviewReady || $this->errorsCount > 0) {
            throw new \DomainException('Импорт нельзя опубликовать до успешного разбора.');
        }
        $this->state = EstimateImportState::Publishing;
    }

    public function markPublished(Estimate $estimate): void
    {
        $this->estimate = $estimate;
        $this->state = EstimateImportState::Published;
        $this->publishedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function markFailed(): void
    {
        $this->state = EstimateImportState::Failed;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEstimate(): ?Estimate
    {
        return $this->estimate;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function getFileId(): Uuid
    {
        return $this->fileId;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getRequestedBy(): User
    {
        return $this->requestedBy;
    }

    public function getTaskId(): Uuid
    {
        return $this->taskId;
    }

    public function getState(): EstimateImportState
    {
        return $this->state;
    }

    public function getRowsCount(): int
    {
        return $this->rowsCount;
    }

    public function getErrorsCount(): int
    {
        return $this->errorsCount;
    }

    public function getWarningsCount(): int
    {
        return $this->warningsCount;
    }

    public function getFileChecksumSha256(): string
    {
        return $this->fileChecksumSha256;
    }

    public function setFileChecksumSha256(string $fileChecksumSha256): EstimateImport
    {
        $this->fileChecksumSha256 = $fileChecksumSha256;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): EstimateImport
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getPublishedAt(): ?DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?DateTimeImmutable $publishedAt): EstimateImport
    {
        $this->publishedAt = $publishedAt;

        return $this;
    }

}
