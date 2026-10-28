<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Shared\Api\Grid\GridQuery;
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

    /** @return list<Warehouse> */
    public function findGridPage(GridQuery $grid): array
    {
        $qb = $this->createQueryBuilder('w');
        $this->applyGridFilters($qb, $grid->filters);
        $sortFields = ['title' => 'w.title', 'address' => 'w.address'];
        foreach ($grid->sort ?: ['title' => 'ASC'] as $field => $direction) {
            $qb->addOrderBy($sortFields[$field], $direction);
        }

        return $qb->addOrderBy('w.id', 'ASC')
            ->setFirstResult(($grid->page - 1) * $grid->perPage)
            ->setMaxResults($grid->perPage)->getQuery()->getResult();
    }

    public function countGrid(GridQuery $grid): int
    {
        $qb = $this->createQueryBuilder('w')->select('COUNT(w.id)');
        $this->applyGridFilters($qb, $grid->filters);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(\Doctrine\ORM\QueryBuilder $qb, array $filters): void
    {
        $qb->andWhere('w.deletedAt IS NULL');
        if (isset($filters['contractId'])) {
            $qb->andWhere('IDENTITY(w.contract) = :contractId')->setParameter('contractId', $filters['contractId']);
        }
        if (isset($filters['query'])) {
            $qb->andWhere('LOWER(w.title) LIKE LOWER(:title)')
                ->setParameter('title', '%'.addcslashes($filters['query'], '%_').'%');
        }
    }
}
