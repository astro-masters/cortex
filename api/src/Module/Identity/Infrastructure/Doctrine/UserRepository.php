<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Shared\Api\Grid\GridQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<User> */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findById(string $id, bool $includeDeleted = false): ?User
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        return $this->findOneBy(['id' => Uuid::fromString($id), ...($includeDeleted ? [] : ['deletedAt' => null])]);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email, 'deletedAt' => null]);
    }

    public function findByPhone(string $phone): ?User
    {
        return $this->findOneBy(['phone' => $phone, 'deletedAt' => null]);
    }

    /** @return list<User> */
    public function search(?string $query, int $page, int $perPage, ?string $roleCode = null, ?UserStatus $status = null, bool $includeDeleted = false): array
    {
        $qb = $this->createQueryBuilder('u')
            ->orderBy('u.fio', SortDirection::Ascending)
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $this->applySearchFilters($qb, $query, $roleCode, $status);
        if (!$includeDeleted) {
            $qb->andWhere('u.deletedAt IS NULL');
        }

        /** @var list<User> $users */
        $users = $qb->getQuery()->getResult();
        if ($users !== []) {
            $this->createQueryBuilder('u')
                ->addSelect('role', 'permission')
                ->leftJoin('u.roles', 'role')
                ->leftJoin('role.permissions', 'permission')
                ->andWhere('u IN (:users)')
                ->setParameter('users', $users)
                ->getQuery()
                ->getResult();
        }

        return $users;
    }

    public function countSearch(?string $query, ?string $roleCode = null, ?UserStatus $status = null, bool $includeDeleted = false): int
    {
        $qb = $this->createQueryBuilder('u')->select('COUNT(DISTINCT u.id)');
        if (!$includeDeleted) {
            $qb->andWhere('u.deletedAt IS NULL');
        }
        $this->applySearchFilters($qb, $query, $roleCode, $status);

        return (int)$qb->getQuery()->getSingleScalarResult();
    }

    /** @return list<User> */
    public function searchGrid(GridQuery $grid, bool $includeDeleted = false): array
    {
        $qb = $this->createQueryBuilder('u');
        if (!$includeDeleted) {
            $qb->andWhere('u.deletedAt IS NULL');
        }
        $this->applyGridFilters($qb, $grid->filters);
        foreach ($grid->sort ? : ['fio' => 'ASC'] as $field => $direction) {
            $qb->addOrderBy('u.'.$field, $direction);
        }
        $qb->addOrderBy('u.id', 'ASC')
            ->setFirstResult(($grid->page - 1) * $grid->perPage)
            ->setMaxResults($grid->perPage);

        /** @var list<User> $users */
        $users = $qb->getQuery()->getResult();
        if ($users !== []) {
            $this->createQueryBuilder('u')->addSelect('role', 'permission')
                ->leftJoin('u.roles', 'role')->leftJoin('role.permissions', 'permission')
                ->andWhere('u IN (:users)')->setParameter('users', $users)->getQuery()->getResult();
        }

        return $users;
    }

    public function countGrid(GridQuery $grid, bool $includeDeleted = false): int
    {
        $qb = $this->createQueryBuilder('u')->select('COUNT(DISTINCT u.id)');
        if (!$includeDeleted) {
            $qb->andWhere('u.deletedAt IS NULL');
        }
        $this->applyGridFilters($qb, $grid->filters);

        return (int)$qb->getQuery()->getSingleScalarResult();
    }

    /** @param array<string, string> $filters */
    private function applyGridFilters(QueryBuilder $qb, array $filters): void
    {
        $status = isset($filters['status']) ? UserStatus::tryFrom($filters['status']) : null;
        $this->applySearchFilters($qb, $filters['query'] ?? null, $filters['role'] ?? null, $status);
        foreach (['>=createdAt' => '>=', '<=createdAt' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $qb->andWhere('u.createdAt '.$operator.' :'.($operator === '>=' ? 'createdFrom' : 'createdTo'))
                    ->setParameter($operator === '>=' ? 'createdFrom' : 'createdTo', new \DateTimeImmutable($filters[$key]));
            }
        }
    }

    private function applySearchFilters(QueryBuilder $qb, ?string $query, ?string $roleCode, ?UserStatus $status): void
    {
        if ($query !== null && $query !== '') {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(u.fio) LIKE LOWER(:query)',
                    'LOWER(u.email) LIKE LOWER(:query)',
                    'u.phone LIKE :query',
                )
            )
                ->setParameter('query', '%'.addcslashes($query, '%_').'%');
        }

        if ($roleCode !== null && $roleCode !== '') {
            $qb->innerJoin('u.roles', 'filterRole')
                ->andWhere('filterRole.code = :roleCode')
                ->setParameter('roleCode', $roleCode);
        }

        if ($status !== null) {
            $qb->andWhere('u.status = :status')
                ->setParameter('status', $status);
        }
    }

    public function countActiveByRoleCode(string $roleCode): int
    {
        return (int)$this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->innerJoin('u.roles', 'role')
            ->andWhere('role.code = :roleCode')
            ->andWhere('u.status = :status')
            ->andWhere('u.deletedAt IS NULL')
            ->setParameter('roleCode', $roleCode)
            ->setParameter('status', UserStatus::Active)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOldestActiveAdministrator(): ?User
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.roles', 'role')
            ->andWhere('role.code = :roleCode')
            ->andWhere('u.status = :status')
            ->andWhere('u.deletedAt IS NULL')
            ->setParameter('roleCode', 'ROLE_ADMIN')
            ->setParameter('status', UserStatus::Active)
            ->orderBy('u.createdAt', SortDirection::Ascending)
            ->addOrderBy('u.id', SortDirection::Ascending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
