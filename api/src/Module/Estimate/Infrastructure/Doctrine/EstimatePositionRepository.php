<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EstimatePosition> */
final class EstimatePositionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimatePosition::class);
    }

    /** @return list<EstimatePosition> */
    public function findForVersion(EstimateVersion $version): array
    {
        return $this->createQueryBuilder('position')
            ->where('position.version = :version')
            ->setParameter('version', $version)
            ->orderBy('position.sortOrder', 'ASC')
            ->addOrderBy('position.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
