<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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

    public function findById(string $id): ?User
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        return $this->find(Uuid::fromString($id));
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    public function findByPhone(string $phone): ?User
    {
        return $this->findOneBy(['phone' => $phone]);
    }

    /** @return list<User> */
    public function search(?string $query, int $page, int $perPage): array
    {
        $qb = $this->createQueryBuilder('u')
            ->orderBy('u.fio', SortDirection::Ascending)
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        if ($query !== null && $query !== '') {
            $qb->andWhere('LOWER(u.fio) LIKE LOWER(:query) OR LOWER(u.email) LIKE LOWER(:query) OR u.phone LIKE :query')
                ->setParameter('query', '%'.addcslashes($query, '%_').'%');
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

    public function countSearch(?string $query): int
    {
        $qb = $this->createQueryBuilder('u')->select('COUNT(u.id)');
        if ($query !== null && $query !== '') {
            $qb->andWhere('LOWER(u.fio) LIKE LOWER(:query) OR LOWER(u.email) LIKE LOWER(:query) OR u.phone LIKE :query')
                ->setParameter('query', '%'.addcslashes($query, '%_').'%');
        }

        return (int)$qb->getQuery()->getSingleScalarResult();
    }

    public function countActiveByRoleCode(string $roleCode): int
    {
        return (int)$this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->innerJoin('u.roles', 'role')
            ->andWhere('role.code = :roleCode')
            ->andWhere('u.status = :status')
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
            ->setParameter('roleCode', 'ROLE_ADMIN')
            ->setParameter('status', UserStatus::Active)
            ->orderBy('u.createdAt', SortDirection::Ascending)
            ->addOrderBy('u.id', SortDirection::Ascending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
