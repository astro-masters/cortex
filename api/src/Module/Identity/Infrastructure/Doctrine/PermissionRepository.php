<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Shared\Api\Grid\GridQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Permission> */
final class PermissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Permission::class);
    }

    public function findByCode(string $code): ?Permission
    {
        return $this->findOneBy(['code' => $code]);
    }

    /** @param list<string> $codes
     * @return list<Permission>
     */
    public function findByCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return $this->findBy(['code' => array_values(array_unique($codes))], ['code' => 'ASC']);
    }

    /** @return list<Permission> */
    public function findFiltered(?string $module, ?string $code, ?string $codeQuery, ?string $query): array
    {
        $builder = $this->createQueryBuilder('permission');

        if ($module !== null) {
            $builder->andWhere('permission.module = :module')->setParameter('module', $module);
        }

        if ($code !== null) {
            $builder->andWhere('permission.code = :code')->setParameter('code', $code);
        }

        if ($codeQuery !== null) {
            $builder->andWhere('LOWER(permission.code) LIKE LOWER(:codeQuery)')
                ->setParameter('codeQuery', '%' . $codeQuery . '%');
        }

        if ($query !== null) {
            $builder->andWhere(
                $builder->expr()->orX(
                    'LOWER(permission.module) LIKE LOWER(:query)',
                    'LOWER(permission.name) LIKE LOWER(:query)',
                    'LOWER(permission.code) LIKE LOWER(:query)',
                ),
            )->setParameter('query', '%' . $query . '%');
        }

        return $builder
            ->orderBy('permission.module', 'ASC')
            ->addOrderBy('permission.code', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Permission> */
    public function findGridPage(GridQuery $grid): array
    {
        $qb = $this->createQueryBuilder('permission');
        $this->applyGridFilters($qb, $grid->filters);
        foreach ($grid->sort ?: ['module' => 'ASC', 'code' => 'ASC'] as $field => $direction) {
            $qb->addOrderBy('permission.'.$field, $direction);
        }

        if ($grid->sort !== [] && !isset($grid->sort['code'])) {
            $qb->addOrderBy('permission.code', 'ASC');
        }

        return $qb->setFirstResult(($grid->page - 1) * $grid->perPage)
            ->setMaxResults($grid->perPage)->getQuery()->getResult();
    }

    public function countGrid(GridQuery $grid): int
    {
        $qb = $this->createQueryBuilder('permission')->select('COUNT(permission.code)');
        $this->applyGridFilters($qb, $grid->filters);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(\Doctrine\ORM\QueryBuilder $qb, array $filters): void
    {
        foreach (['module', 'code'] as $field) {
            if (isset($filters[$field])) {
                $qb->andWhere('permission.'.$field.' = :'.$field)->setParameter($field, $filters[$field]);
            }
        }
        if (isset($filters['query'])) {
            $qb->andWhere('LOWER(permission.module) LIKE LOWER(:query) OR LOWER(permission.name) LIKE LOWER(:query) OR LOWER(permission.code) LIKE LOWER(:query)')
                ->setParameter('query', '%'.addcslashes($filters['query'], '%_').'%');
        }
    }
}
