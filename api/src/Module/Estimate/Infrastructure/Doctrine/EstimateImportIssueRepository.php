<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EstimateImportIssue> */
final class EstimateImportIssueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimateImportIssue::class);
    }

    public function removeCatalogIssues(EstimateImport $import): void
    {
        foreach ($this->findForImport($import) as $issue) {
            if (str_starts_with($issue->getCode(), 'catalog_')) {
                $this->getEntityManager()->remove($issue);
            }
        }
    }

    /** @return list<EstimateImportIssue> */
    public function findForImport(EstimateImport $import): array
    {
        return $this->findBy(['import' => $import]);
    }

    public function countBlockingNonCatalogIssues(EstimateImport $import): int
    {
        $count = 0;
        foreach ($this->findForImport($import) as $issue) {
            if ($issue->getSeverity() === EstimateImportIssueSeverity::Error && !str_starts_with($issue->getCode(), 'catalog_')) {
                ++$count;
            }
        }

        return $count;
    }
}
