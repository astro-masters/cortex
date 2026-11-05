<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_upd_receipt_draft')]
final class UpdReceiptDraft
{
    #[ORM\Id, ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(name: 'file_id', length: 36)]
    private string $fileId;

    #[ORM\Column(name: 'file_hash', length: 64)]
    private string $fileHash;

    /** @var array<string, array{contractId: ?string, warehouseId: ?string, zoneId: ?string, estimatePositionId: ?string, metricId: ?string}> */
    #[ORM\Column(type: 'json')]
    private array $assignments = [];

    /** @var list<string> */
    #[ORM\Column(name: 'document_ids', type: 'json')]
    private array $documentIds = [];

    #[ORM\Column(name: 'created_by_id', length: 36)]
    private string $createdById;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(string $fileId, string $fileHash, string $createdById)
    {
        $this->id = Uuid::v7();
        $this->fileId = $fileId;
        $this->fileHash = $fileHash;
        $this->createdById = $createdById;
        $this->createdAt = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): string
    {
        return $this->id->toRfc4122();
    }

    public function getFileId(): string
    {
        return $this->fileId;
    }

    public function getFileHash(): string
    {
        return $this->fileHash;
    }

    public function getCreatedById(): string
    {
        return $this->createdById;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return array<string, array{contractId: ?string, warehouseId: ?string, zoneId: ?string, estimatePositionId: ?string, metricId: ?string}> */
    public function getAssignments(): array
    {
        return $this->assignments;
    }

    /** @param array<string, array{contractId: ?string, warehouseId: ?string, zoneId: ?string, estimatePositionId: ?string, metricId: ?string}> $assignments */
    public function setAssignments(array $assignments): void
    {
        $this->assignments = $assignments;
    }

    /** @return list<string> */
    public function getDocumentIds(): array
    {
        return $this->documentIds;
    }

    /** @param list<string> $ids */
    public function setDocumentIds(array $ids): void
    {
        $this->documentIds = $ids;
    }
}
