<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Domain\Entity;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Work\Domain\Enum\WorkStatus;
use Cortex\Module\Work\Infrastructure\Doctrine\WorkItemRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkItemRepository::class)]
#[ORM\Table(name: 'work_item')]
class WorkItem
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\Column(length: 2000)]
    private string $title;

    #[ORM\ManyToOne(targetEntity: MeasurementUnit::class)]
    #[ORM\JoinColumn(name: 'metric_id', nullable: false, onDelete: 'RESTRICT')]
    private MeasurementUnit $metric;

    #[ORM\Column(name: 'planned_quantity', type: 'decimal', precision: 18, scale: 4)]
    private string $plannedQuantity;

    #[ORM\Column(name: 'execution_unit_price', type: 'decimal', precision: 18, scale: 2)]
    private string $executionUnitPrice;

    #[ORM\Column(name: 'auxiliary_materials_unit_price', type: 'decimal', precision: 18, scale: 2)]
    private string $auxiliaryMaterialsUnitPrice;

    #[ORM\Column(enumType: WorkStatus::class)]
    private WorkStatus $status = WorkStatus::Planned;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_created_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userCreated;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_updated_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userUpdated;

    public function __construct(
        string $title,
        MeasurementUnit $metric,
        string $plannedQuantity,
        string $executionUnitPrice,
        string $auxiliaryMaterialsUnitPrice,
        User $actor
    ) {
        $this->title = $title;
        $this->metric = $metric;
        $this->plannedQuantity = $plannedQuantity;
        $this->executionUnitPrice = $executionUnitPrice;
        $this->auxiliaryMaterialsUnitPrice = $auxiliaryMaterialsUnitPrice;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMetric(): MeasurementUnit
    {
        return $this->metric;
    }

    public function getPlannedQuantity(): string
    {
        return $this->plannedQuantity;
    }

    public function getExecutionUnitPrice(): string
    {
        return $this->executionUnitPrice;
    }

    public function getAuxiliaryMaterialsUnitPrice(): string
    {
        return $this->auxiliaryMaterialsUnitPrice;
    }

    public function getStatus(): WorkStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getUserCreated(): User
    {
        return $this->userCreated;
    }

    public function getUserUpdated(): User
    {
        return $this->userUpdated;
    }

}
