<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Warehouse> */
final class WarehouseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Warehouse::class);
    }

    public function findActive(string $id): ?Warehouse
    {
        return $this->createQueryBuilder('w')->andWhere('w.id = :id')->andWhere('w.deletedAt IS NULL')->setParameter(
            'id',
            $id
        )->getQuery()->getOneOrNullResult();
    }

    /** @return list<Warehouse> */
    public function findPage(int $page, int $size): array
    {
        return $this->createQueryBuilder('w')->andWhere('w.deletedAt IS NULL')->orderBy('w.title', 'ASC')->setFirstResult(($page - 1) * $size)->setMaxResults(
            $size
        )->getQuery()->getResult();
    }

    public function countActive(): int
    {
        return (int)$this->createQueryBuilder('w')->select('COUNT(w.id)')->andWhere('w.deletedAt IS NULL')->getQuery()->getSingleScalarResult();
    }
}
