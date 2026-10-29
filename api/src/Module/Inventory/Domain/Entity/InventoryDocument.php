<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_document')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_document_request_key', columns: ['request_key'])]
#[ORM\UniqueConstraint(name: 'uniq_inventory_document_reversal', columns: ['reverses_document_id'])]
class InventoryDocument
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(name: 'warehouse_id', nullable: false, onDelete: 'RESTRICT')]
    private Warehouse $warehouse;
    #[ORM\Column(enumType: InventoryDocumentType::class)]
    private InventoryDocumentType $type;
    #[ORM\Column(enumType: InventoryDocumentStatus::class)]
    private InventoryDocumentStatus $status = InventoryDocumentStatus::Draft;
    #[ORM\Column(length: 100)]
    private string $number;
    #[ORM\Column(name: 'document_date', type: 'date_immutable')]
    private DateTimeImmutable $documentDate;
    #[ORM\ManyToOne(targetEntity: StoredFile::class)]
    #[ORM\JoinColumn(name: 'source_file_id', nullable: true, onDelete: 'RESTRICT')]
    private ?StoredFile $sourceFile;
    #[ORM\ManyToOne(targetEntity: EstimateVersion::class)]
    #[ORM\JoinColumn(name: 'estimate_version_id', nullable: true, onDelete: 'RESTRICT')]
    private ?EstimateVersion $estimateVersion = null;
    #[ORM\Column(name: 'source_external_id', length: 500, nullable: true)]
    private ?string $sourceExternalId = null;
    #[ORM\Column(name: 'source_upd_number', length: 100, nullable: true)]
    private ?string $sourceUpdNumber = null;
    #[ORM\Column(name: 'source_hash', length: 64, nullable: true)]
    private ?string $sourceHash = null;
    #[ORM\Column(name: 'import_request_hash', length: 64, nullable: true)]
    private ?string $importRequestHash = null;
    #[ORM\OneToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'reverses_document_id', nullable: true, onDelete: 'RESTRICT')]
    private ?self $reversesDocument = null;
    #[ORM\Column(name: 'reversal_reason', length: 1000, nullable: true)]
    private ?string $reversalReason = null;
    #[ORM\Column(name: 'request_key', length: 100, nullable: true, unique: true)]
    private ?string $requestKey;
    #[ORM\Column(name: 'posted_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $postedAt = null;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'posted_by_id', nullable: true, onDelete: 'RESTRICT')]
    private ?User $postedBy = null;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_created_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userCreated;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_updated_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userUpdated;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(
        Warehouse $warehouse,
        string $number,
        DateTimeImmutable $documentDate,
        ?StoredFile $sourceFile,
        ?string $requestKey,
        User $actor
    ) {
        $this->warehouse = $warehouse;
        $this->type = InventoryDocumentType::Receipt;
        $this->number = $number;
        $this->documentDate = $documentDate;
        $this->sourceFile = $sourceFile;
        $this->requestKey = $requestKey;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public static function reversal(self $source, string $reason, User $actor): self
    {
        $document = new self(
            $source->getWarehouse(),
            'ОТМЕНА-ПРИХОДА-'.$source->getId(),
            new DateTimeImmutable('today', new \DateTimeZone('UTC')),
            $source->getSourceFile(),
            null,
            $actor,
        );
        $document->type = InventoryDocumentType::ReceiptReversal;
        $document->estimateVersion = $source->estimateVersion;
        $document->status = InventoryDocumentStatus::Posted;
        $document->reversesDocument = $source;
        $document->reversalReason = $reason;
        $document->postedAt = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $document->postedBy = $actor;

        return $document;
    }

    public function getWarehouse(): Warehouse
    {
        return $this->warehouse;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getSourceFile(): ?StoredFile
    {
        return $this->sourceFile;
    }

    public function getEstimateVersion(): ?EstimateVersion
    {
        return $this->estimateVersion;
    }

    public function setEstimateVersion(?EstimateVersion $version): void
    {
        $this->estimateVersion = $version;
    }

    public function setImportSource(string $externalId, string $number, string $hash, string $requestHash): void
    {
        $this->sourceExternalId = $externalId;
        $this->sourceUpdNumber = $number;
        $this->sourceHash = $hash;
        $this->importRequestHash = $requestHash;
    }

    public function getImportRequestHash(): ?string
    {
        return $this->importRequestHash;
    }

    public function getSourceExternalId(): ?string
    {
        return $this->sourceExternalId;
    }

    public function getSourceHash(): ?string
    {
        return $this->sourceHash;
    }

    public function getType(): InventoryDocumentType
    {
        return $this->type;
    }

    public function getStatus(): InventoryDocumentStatus
    {
        return $this->status;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getDocumentDate(): DateTimeImmutable
    {
        return $this->documentDate;
    }

    public function getReversesDocument(): ?self
    {
        return $this->reversesDocument;
    }

    public function getReversalReason(): ?string
    {
        return $this->reversalReason;
    }

    public function getRequestKey(): ?string
    {
        return $this->requestKey;
    }

    public function getPostedAt(): ?DateTimeImmutable
    {
        return $this->postedAt;
    }

    public function getPostedBy(): ?User
    {
        return $this->postedBy;
    }

    public function getUserCreated(): User
    {
        return $this->userCreated;
    }

    public function getUserUpdated(): User
    {
        return $this->userUpdated;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateDraft(Warehouse $warehouse, string $number, DateTimeImmutable $documentDate, ?StoredFile $sourceFile, User $actor): void
    {
        if ($this->status !== InventoryDocumentStatus::Draft || $this->type !== InventoryDocumentType::Receipt) {
            throw new \DomainException('Изменять можно только черновик прихода.');
        }
        $this->warehouse = $warehouse;
        $this->number = $number;
        $this->documentDate = $documentDate;
        $this->sourceFile = $sourceFile;
        $this->userUpdated = $actor;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function markPosted(User $actor): void
    {
        if ($this->type !== InventoryDocumentType::Receipt || $this->status !== InventoryDocumentStatus::Draft) {
            throw new \DomainException('Провести можно только черновик прихода.');
        }
        $this->status = InventoryDocumentStatus::Posted;
        $this->postedAt = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->postedBy = $actor;
        $this->userUpdated = $actor;
        $this->updatedAt = $this->postedAt;
    }

}
