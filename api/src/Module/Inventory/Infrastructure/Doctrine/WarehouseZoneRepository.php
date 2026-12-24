<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<WarehouseZone> */
final class WarehouseZoneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WarehouseZone::class);
    }

    /** @return list<WarehouseZone> */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('zone')
            ->addSelect('warehouse')
            ->leftJoin('zone.warehouse', 'warehouse')
            ->orderBy('zone.title', 'ASC')
            ->addOrderBy('zone.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
