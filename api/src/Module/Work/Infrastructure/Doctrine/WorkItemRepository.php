<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Work\Domain\Entity\WorkItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<WorkItem> */
final class WorkItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkItem::class);
    }

    public function isUsedByMetric(MeasurementUnit $unit): bool
    {
        return (int)$this->createQueryBuilder('w')->select('COUNT(w.id)')
                ->andWhere('w.metric = :unit')->setParameter('unit', $unit)
                ->getQuery()->getSingleScalarResult() > 0;
    }
}
