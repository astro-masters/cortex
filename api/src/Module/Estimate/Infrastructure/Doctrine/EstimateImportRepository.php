<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<EstimateImport> */
class EstimateImportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimateImport::class);
    }

    public function findById(string $id): ?EstimateImport
    {
        return Uuid::isValid($id) ? $this->find(Uuid::fromString($id)) : null;
    }
    public function hasOtherImportForFile(EstimateImport $import): bool
    {
        return (int)$this->createQueryBuilder('import')
            ->select('COUNT(import.id)')
            ->andWhere('import.fileId = :fileId')
            ->andWhere('import.id != :importId')
            ->setParameter('fileId', $import->getFileId(), 'uuid')
            ->setParameter('importId', $import->getId(), 'uuid')
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

}
