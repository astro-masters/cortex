<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<MeasurementUnit> */
final class MeasurementUnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MeasurementUnit::class);
    }

    public function findActive(string $id): ?MeasurementUnit
    {
        return $this->createQueryBuilder('u')->andWhere('u.id = :id')->andWhere('u.deletedAt IS NULL')
            ->setParameter('id', $id)->getQuery()->getOneOrNullResult();
    }

    public function findByCode(string $code): ?MeasurementUnit
    {
        return $this->findOneBy(['code' => $code]);
    }

    public function findActiveByNormalizedTitle(string $title): ?MeasurementUnit
    {
        return $this->createQueryBuilder('u')
            ->andWhere('LOWER(u.title) = :title')
            ->andWhere('u.deletedAt IS NULL')
            ->setParameter('title', $title)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<MeasurementUnit> */
    public function findPage(int $page, int $size): array
    {
        return $this->createQueryBuilder('u')->andWhere('u.deletedAt IS NULL')->orderBy('u.title', 'ASC')
            ->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult();
    }

    public function countActive(): int
    {
        return (int)$this->createQueryBuilder('u')->select('COUNT(u.id)')->andWhere('u.deletedAt IS NULL')->getQuery()->getSingleScalarResult();
    }

    /** @return list<MeasurementUnit> */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('u')->andWhere('u.deletedAt IS NULL')
            ->orderBy('u.title', 'ASC')->getQuery()->getResult();
    }
}
