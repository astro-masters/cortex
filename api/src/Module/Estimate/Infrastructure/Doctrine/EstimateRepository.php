<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<Estimate> */
class EstimateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Estimate::class);
    }

    public function findById(string $id): ?Estimate
    {
        return Uuid::isValid($id) ? $this->find(Uuid::fromString($id)) : null;
    }
}
