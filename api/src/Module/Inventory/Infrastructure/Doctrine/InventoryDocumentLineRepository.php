<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<InventoryDocumentLine> */
final class InventoryDocumentLineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InventoryDocumentLine::class);
    }

    /** @return list<InventoryDocumentLine> */
    public function findForDocument(InventoryDocument $document): array
    {
        return $this->createQueryBuilder('line')
            ->addSelect('metric', 'estimatePosition', 'zone')
            ->innerJoin('line.metric', 'metric')
            ->leftJoin('line.estimatePosition', 'estimatePosition')
            ->leftJoin('line.zone', 'zone')
            ->andWhere('line.document = :document')
            ->setParameter('document', $document)
            ->orderBy('line.lineNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findForDocumentById(InventoryDocument $document, string $id): ?InventoryDocumentLine
    {
        return $this->findOneBy(['document' => $document, 'id' => $id]);
    }

    public function nextLineNumber(InventoryDocument $document): int
    {
        return (int)$this->getEntityManager()->getConnection()->fetchOne(
            'SELECT COALESCE(MAX(line_number), 0) + 1 FROM inventory_document_line WHERE document_id = :document',
            ['document' => $document->getId()],
        );
    }

    public function usesProduct(Product $product): bool
    {
        return $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT 1 FROM inventory_document_line WHERE product_id = :id LIMIT 1',
            ['id' => $product->getId()],
        ) !== false;
    }

    public function usesMeasurementUnit(MeasurementUnit $unit): bool
    {
        return $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT 1 FROM inventory_document_line WHERE metric_id = :id LIMIT 1',
            ['id' => $unit->getId()],
        ) !== false;
    }
}
