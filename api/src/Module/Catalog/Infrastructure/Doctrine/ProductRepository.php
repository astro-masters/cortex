<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use Cortex\Shared\Api\Grid\GridQuery;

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

    public function insertIfAbsent(string $title, string $normalized, string $key, MeasurementUnit $unit, string $rate, User $actor): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO catalog_product (title, normalized_title, identity_key, metric_id, metric_rate, created_at, updated_at, user_created_id, user_updated_id, deleted_at) '
            .'VALUES (:title, :normalized, :key, :metric, :rate, :created, :updated, :actor, :actor, NULL) '
            .'ON CONFLICT (identity_key) DO NOTHING',
            [
                'title' => $title,
                'normalized' => $normalized,
                'key' => $key,
                'metric' => $unit->getId(),
                'rate' => $rate,
                'created' => $now,
                'updated' => $now,
                'actor' => $actor->getId()->toRfc4122(),
            ],
            ['created' => Types::DATETIME_IMMUTABLE, 'updated' => Types::DATETIME_IMMUTABLE],
        );
    }

    public function isUsedByUnit(\Cortex\Module\Catalog\Domain\Entity\MeasurementUnit $unit): bool
    {
        return (int)$this->createQueryBuilder('p')->select('COUNT(p.id)')->andWhere('p.metric = :unit')
                ->setParameter('unit', $unit)->getQuery()->getSingleScalarResult() > 0;
    }

    /** @return list<Product> */
    public function findPage(int $page, int $size, ?string $title, ?string $metricId): array
    {
        $qb = $this->createQueryBuilder('p')->addSelect('metric')->innerJoin('p.metric', 'metric')
            ->andWhere('p.deletedAt IS NULL')->orderBy('p.title', 'ASC')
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

    /** @return list<Product> */
    public function findGridPage(GridQuery $grid): array
    {
        $qb = $this->createQueryBuilder('p')->addSelect('metric')->innerJoin('p.metric', 'metric');
        $this->applyGridFilters($qb, $grid->filters);
        $sortFields = ['title' => 'p.title', 'metricTitle' => 'metric.title', 'metricRate' => 'p.metricRate', 'createdAt' => 'p.createdAt'];
        foreach ($grid->sort ?: ['title' => 'ASC'] as $field => $direction) {
            $qb->addOrderBy($sortFields[$field], $direction);
        }

        return $qb->addOrderBy('p.id', 'ASC')
            ->setFirstResult(($grid->page - 1) * $grid->perPage)
            ->setMaxResults($grid->perPage)->getQuery()->getResult();
    }

    public function countGrid(GridQuery $grid): int
    {
        $qb = $this->createQueryBuilder('p')->select('COUNT(p.id)');
        $this->applyGridFilters($qb, $grid->filters);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(\Doctrine\ORM\QueryBuilder $qb, array $filters): void
    {
        $qb->andWhere('p.deletedAt IS NULL');
        if (isset($filters['query'])) {
            $qb->andWhere('LOWER(p.title) LIKE LOWER(:title)')->setParameter('title', '%'.addcslashes($filters['query'], '%_').'%');
        }
        if (isset($filters['metricId'])) {
            $qb->andWhere('IDENTITY(p.metric) = :metricId')->setParameter('metricId', $filters['metricId']);
        }
        foreach (['>=createdAt' => '>=', '<=createdAt' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $parameter = $operator === '>=' ? 'createdFrom' : 'createdTo';
                $qb->andWhere('p.createdAt '.$operator.' :'.$parameter)
                    ->setParameter($parameter, new \DateTimeImmutable($filters[$key]));
            }
        }
    }
}
