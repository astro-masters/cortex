<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
    public function findPage(int $page, int $size): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('warehouse')
            ->innerJoin('d.warehouse', 'warehouse')
            ->orderBy('d.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size)
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int)$this->count([]);
    }
}
