<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<EstimateVersion> */
class EstimateVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimateVersion::class);
    }

    public function nextNumber(Estimate $estimate): int
    {
        $value = $this->createQueryBuilder('version')
            ->select('MAX(version.number)')
            ->where('version.estimate = :estimate')
            ->setParameter('estimate', $estimate)
            ->getQuery()
            ->getSingleScalarResult();

        return (int)$value + 1;
    }

    public function findLatest(Estimate $estimate): ?EstimateVersion
    {
        return $this->findOneBy(['estimate' => $estimate], ['number' => 'DESC']);
    }

    public function findById(string $id): ?EstimateVersion
    {
        return Uuid::isValid($id) ? $this->find(Uuid::fromString($id)) : null;
    }
}
