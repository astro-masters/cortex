<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Work\Domain\Entity\WorkItem;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'estimate_position_work')]
#[ORM\UniqueConstraint(name: 'uniq_estimate_position_work_position', columns: ['estimate_position_id'])]
#[ORM\UniqueConstraint(name: 'uniq_estimate_position_work_work', columns: ['work_id'])]
class EstimatePositionWork
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\OneToOne(targetEntity: EstimatePosition::class)]
    #[ORM\JoinColumn(name: 'estimate_position_id', nullable: false, onDelete: 'RESTRICT')]
    private EstimatePosition $position;

    #[ORM\OneToOne(targetEntity: WorkItem::class)]
    #[ORM\JoinColumn(name: 'work_id', nullable: false, onDelete: 'RESTRICT')]
    private WorkItem $work;

    public function __construct(EstimatePosition $position, WorkItem $work)
    {
        if ($position->getType() !== EstimateImportRowType::Work) {
            throw new \InvalidArgumentException('Работу можно связать только со строкой Р.');
        }
        $this->position = $position;
        $this->work = $work;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getPosition(): EstimatePosition
    {
        return $this->position;
    }

    public function getWork(): WorkItem
    {
        return $this->work;
    }

}
