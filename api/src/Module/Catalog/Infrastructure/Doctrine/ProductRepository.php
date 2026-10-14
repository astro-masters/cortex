<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
final class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findActive(string $id): ?Product
    {
        return $this->createQueryBuilder('p')->andWhere('p.id = :id')->andWhere('p.deletedAt IS NULL')
            ->setParameter('id', $id)->getQuery()->getOneOrNullResult();
    }

    public function findByNormalizedTitle(string $title): ?Product
    {
        return $this->findOneBy(['normalizedTitle' => $title]);
    }

    public function findByIdentityKey(string $key): ?Product
    {
        return $this->findOneBy(['identityKey' => $key]);
    }

    public function isUsedByUnit(\Cortex\Module\Catalog\Domain\Entity\MeasurementUnit $unit): bool
    {
        return (int)$this->createQueryBuilder('p')->select('COUNT(p.id)')->andWhere('p.metric = :unit')
                ->setParameter('unit', $unit)->getQuery()->getSingleScalarResult() > 0;
    }

    /** @return list<Product> */
    public function findPage(int $page, int $size, ?string $title, ?string $metricId): array
    {
        $qb = $this->createQueryBuilder('p')->andWhere('p.deletedAt IS NULL')->orderBy('p.title', 'ASC')
            ->setFirstResult(($page - 1) * $size)->setMaxResults($size);
        if ($title !== null) {
            $qb->andWhere('LOWER(p.title) LIKE LOWER(:title)')->setParameter('title', '%'.$title.'%');
        }
        if ($metricId !== null) {
            $qb->andWhere('IDENTITY(p.metric) = :metricId')->setParameter('metricId', $metricId);
        }

        return $qb->getQuery()->getResult();
    }

    public function countSearch(?string $title, ?string $metricId): int
    {
        $qb = $this->createQueryBuilder('p')->select('COUNT(p.id)')->andWhere('p.deletedAt IS NULL');
        if ($title !== null) {
            $qb->andWhere('LOWER(p.title) LIKE LOWER(:title)')->setParameter('title', '%'.$title.'%');
        }
        if ($metricId !== null) {
            $qb->andWhere('IDENTITY(p.metric) = :metricId')->setParameter('metricId', $metricId);
        }

        return (int)$qb->getQuery()->getSingleScalarResult();
    }
}
