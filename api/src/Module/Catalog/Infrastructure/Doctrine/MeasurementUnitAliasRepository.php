<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<MeasurementUnitAlias> */
final class MeasurementUnitAliasRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MeasurementUnitAlias::class);
    }

    /** @return list<MeasurementUnitAlias> */
    public function findForUnit(MeasurementUnit $unit): array
    {
        return $this->findBy(['unit' => $unit], ['normalizedAlias' => 'ASC']);
    }

    public function findForUnitById(MeasurementUnit $unit, string $id): ?MeasurementUnitAlias
    {
        return $this->findOneBy(['unit' => $unit, 'id' => $id]);
    }

    public function findByNormalizedAlias(string $alias): ?MeasurementUnitAlias
    {
        return $this->findOneBy(['normalizedAlias' => $alias]);
    }
}
