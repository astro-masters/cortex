<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<InventoryDocument> */
final class InventoryDocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InventoryDocument::class);
    }

    public function findByRequestKey(string $key): ?InventoryDocument
    {
        return $this->findOneBy(['requestKey' => $key]);
    }

    public function findImportedSource(string $contractId, string $number, string $externalId): ?InventoryDocument
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.warehouse', 'warehouse')
            ->andWhere('IDENTITY(warehouse.contract) = :contractId')->setParameter('contractId', $contractId)
            ->andWhere('(d.sourceUpdNumber = :number OR d.sourceExternalId = :externalId)')
            ->setParameter('number', $number)->setParameter('externalId', $externalId)
            ->orderBy('d.createdAt', 'DESC')->addOrderBy('d.id', 'DESC')
            ->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    public function lockRequestKey(string $key): void
    {
        $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT pg_advisory_xact_lock(hashtextextended(:key, 0))',
            ['key' => $key],
        );
    }

    public function findByReversesDocument(InventoryDocument $document): ?InventoryDocument
    {
        return $this->findOneBy(['reversesDocument' => $document]);
    }

    public function findActiveDraft(string $id): ?InventoryDocument
    {
        return $this->createQueryBuilder('d')->andWhere('d.id = :id')->andWhere('d.status = :status')->andWhere('d.type = :type')
            ->setParameter('id', $id)->setParameter('status', InventoryDocumentStatus::Draft)->setParameter(
                'type',
                InventoryDocumentType::Receipt
            )->getQuery()->getOneOrNullResult();
    }

    /** @return list<InventoryDocument> */
    public function findPage(int $page, int $size, ?string $number = null, ?string $status = null, ?string $type = null, ?string $warehouseId = null, bool $sortByCreatedAt = false): array
    {
        $query = $this->createQueryBuilder('d')
            ->addSelect('warehouse', 'sourceFile')
            ->innerJoin('d.warehouse', 'warehouse')
            ->leftJoin('d.sourceFile', 'sourceFile');
        $this->applyFilters($query, $number, $status, $type, $warehouseId);

        if (!$sortByCreatedAt) {
            $query->orderBy('d.documentDate', 'DESC');
        }

        return $query
            ->addOrderBy('d.createdAt', 'DESC')
            ->addOrderBy('d.id', 'DESC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size)
            ->getQuery()
            ->getResult();
    }

    public function countFiltered(?string $number = null, ?string $status = null, ?string $type = null, ?string $warehouseId = null): int
    {
        $query = $this->createQueryBuilder('d')->select('COUNT(d.id)');
        $this->applyFilters($query, $number, $status, $type, $warehouseId);

        return (int)$query->getQuery()->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return $this->countFiltered();
    }

    private function applyFilters(QueryBuilder $query, ?string $number, ?string $status, ?string $type, ?string $warehouseId): void
    {
        if ($warehouseId !== null) {
            $query->andWhere('IDENTITY(d.warehouse) = :warehouseId')->setParameter('warehouseId', $warehouseId);
        }
        if ($number !== null && $number !== '') {
            $query->andWhere('LOWER(d.number) LIKE LOWER(:number)')->setParameter('number', '%'.$number.'%');
        }
        if ($status !== null) {
            $query->andWhere('d.status = :status')->setParameter('status', $status);
        }
        if ($type !== null) {
            $query->andWhere('d.type = :type')->setParameter('type', $type);
        }
    }
}
