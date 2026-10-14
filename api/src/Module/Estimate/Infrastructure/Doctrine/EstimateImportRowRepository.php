<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EstimateImportRow> */
class EstimateImportRowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimateImportRow::class);
    }

    /** @return list<EstimateImportRow> */
    public function findForImport(EstimateImport $import): array
    {
        return $this->findBy(['import' => $import], ['sortOrder' => 'ASC']);
    }

    public function findByIdForImport(string $id, EstimateImport $import): ?EstimateImportRow
    {
        return $this->findOneBy(['id' => $id, 'import' => $import]);
    }
}
