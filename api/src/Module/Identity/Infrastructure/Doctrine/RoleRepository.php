<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Shared\Api\Grid\GridQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Role> */
final class RoleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    public function findByCode(string $code): ?Role
    {
        return $this->findOneBy(['code' => $code]);
    }

    /** @return list<Role> */
    public function findAllWithPermissions(): array
    {
        return $this->createQueryBuilder('role')
            ->addSelect('permission')
            ->leftJoin('role.permissions', 'permission')
            ->orderBy('role.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Role> */
    public function findGridPage(GridQuery $grid): array
    {
        $qb = $this->createQueryBuilder('role');
        $this->applyGridFilters($qb, $grid->filters);
        foreach ($grid->sort ?: ['name' => 'ASC'] as $field => $direction) {
            $qb->addOrderBy('role.'.$field, $direction);
        }
        /** @var list<Role> $roles */
        $roles = $qb->addOrderBy('role.id', 'ASC')
            ->setFirstResult(($grid->page - 1) * $grid->perPage)
            ->setMaxResults($grid->perPage)->getQuery()->getResult();
        if ($roles !== []) {
            $this->createQueryBuilder('role')->addSelect('permission')
                ->leftJoin('role.permissions', 'permission')
                ->andWhere('role IN (:roles)')->setParameter('roles', $roles)->getQuery()->getResult();
        }

        return $roles;
    }

    public function countGrid(GridQuery $grid): int
    {
        $qb = $this->createQueryBuilder('role')->select('COUNT(role.id)');
        $this->applyGridFilters($qb, $grid->filters);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(\Doctrine\ORM\QueryBuilder $qb, array $filters): void
    {
        if (isset($filters['query'])) {
            $permissionSearch = $this->getEntityManager()->createQueryBuilder()
                ->select('matchingPermission.id')
                ->from(Permission::class, 'matchingPermission')
                ->andWhere('matchingPermission MEMBER OF role.permissions')
                ->andWhere('LOWER(matchingPermission.name) LIKE LOWER(:query)');
            $qb->andWhere($qb->expr()->orX(
                'LOWER(role.name) LIKE LOWER(:query)',
                'LOWER(role.code) LIKE LOWER(:query)',
                $qb->expr()->exists($permissionSearch->getDQL()),
            ))
                ->setParameter('query', '%'.addcslashes($filters['query'], '%_').'%');
        }
        foreach (['name', 'code'] as $field) {
            if (isset($filters[$field])) {
                $qb->andWhere('LOWER(role.'.$field.') LIKE LOWER(:'.$field.')')
                    ->setParameter($field, '%'.addcslashes($filters[$field], '%_').'%');
            }
        }
        if (isset($filters['type'])) {
            $qb->andWhere('role.system = :system')->setParameter('system', $filters['type'] === 'system');
        }
    }

    /** @param list<string> $codes
     * @return list<Role>
     */
    public function findByCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return $this->findBy(['code' => array_values(array_unique($codes))], ['name' => 'ASC']);
    }
}
