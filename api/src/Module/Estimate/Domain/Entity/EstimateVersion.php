<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'estimate_version')]
#[ORM\UniqueConstraint(name: 'uniq_estimate_version_number', columns: ['estimate_id', 'number'])]
class EstimateVersion
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Estimate::class)]
    #[ORM\JoinColumn(name: 'estimate_id', nullable: false, onDelete: 'CASCADE')]
    private Estimate $estimate;

    #[ORM\OneToOne(targetEntity: EstimateImport::class)]
    #[ORM\JoinColumn(name: 'source_import_id', unique: true, nullable: false, onDelete: 'RESTRICT')]
    private EstimateImport $sourceImport;

    #[ORM\Column]
    private int $number;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Estimate $estimate, EstimateImport $sourceImport, int $number)
    {
        $this->id = Uuid::v7();
        $this->estimate = $estimate;
        $this->sourceImport = $sourceImport;
        $this->number = $number;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEstimate(): Estimate
    {
        return $this->estimate;
    }

    public function getSourceImport(): EstimateImport
    {
        return $this->sourceImport;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

}
