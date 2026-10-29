<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Project\Domain\Entity\Contract;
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

    public function hasDocumentsWithOtherEstimate(Warehouse $warehouse, Contract $contract): bool
    {
        return (int) $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(d.id)')->from(InventoryDocument::class, 'd')
            ->join('d.estimateVersion', 'v')->join('v.estimate', 'e')
            ->andWhere('d.warehouse = :warehouse')
            ->andWhere('(e.contract IS NULL OR e.contract != :contract)')
            ->setParameter('warehouse', $warehouse)->setParameter('contract', $contract)
            ->getQuery()->getSingleScalarResult() > 0;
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
    public function findContractWarehouses(): array
    {
        return $this->createQueryBuilder('w')->andWhere('w.deletedAt IS NULL')
            ->andWhere('w.contract IS NOT NULL')->orderBy('w.title', 'ASC')->getQuery()->getResult();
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

    /** @return list<Contract> */
    public function findGridContracts(): array
    {
        return $this->getEntityManager()->createQueryBuilder()->select('c')->from(Contract::class, 'c')
            ->andWhere('EXISTS (SELECT w2.id FROM '.Warehouse::class.' w2 WHERE w2.contract = c AND w2.deletedAt IS NULL)')
            ->orderBy('c.number', 'ASC')->getQuery()->getResult();
    }

    /** @return list<Estimate> */
    public function findGridEstimates(): array
    {
        return $this->getEntityManager()->createQueryBuilder()->select('e')->from(Estimate::class, 'e')
            ->andWhere('EXISTS (SELECT w2.id FROM '.Warehouse::class.' w2 WHERE w2.contract = e.contract AND w2.deletedAt IS NULL)')
            ->orderBy('e.name', 'ASC')->getQuery()->getResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(\Doctrine\ORM\QueryBuilder $qb, array $filters): void
    {
        $qb->andWhere('w.deletedAt IS NULL');
        if (isset($filters['contractId'])) {
            $qb->andWhere('IDENTITY(w.contract) = :contractId')->setParameter('contractId', $filters['contractId']);
        }
        if (isset($filters['estimateId'])) {
            $qb->andWhere('EXISTS (SELECT e2.id FROM '.Estimate::class.' e2 WHERE e2.contract = w.contract AND e2.id = :estimateId)')
                ->setParameter('estimateId', \Symfony\Component\Uid\Uuid::fromString($filters['estimateId']), 'uuid');
        }
        if (isset($filters['query'])) {
            $qb->andWhere('LOWER(w.title) LIKE LOWER(:title)')
                ->setParameter('title', '%'.addcslashes($filters['query'], '%_').'%');
        }
    }
}
