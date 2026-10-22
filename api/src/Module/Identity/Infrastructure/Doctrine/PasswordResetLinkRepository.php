<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\PasswordResetLink;
use Cortex\Module\Identity\Domain\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PasswordResetLink> */
final class PasswordResetLinkRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PasswordResetLink::class);
    }

    public function findLatestForUser(User $user): ?PasswordResetLink
    {
        return $this->findOneBy(['user' => $user], ['createdAt' => 'DESC']);
    }

    public function consumeActiveForUser(User $user, DateTimeImmutable $now): void
    {
        $this->createQueryBuilder('link')
            ->update()
            ->set('link.usedAt', ':now')
            ->where('link.user = :user')
            ->andWhere('link.usedAt IS NULL')
            ->andWhere('link.expiresAt > :now')
            ->setParameter('user', $user)
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();
    }

    public function deleteStale(DateTimeImmutable $cutoff): int
    {
        return $this->createQueryBuilder('link')
            ->delete()
            ->where('link.expiresAt <= :cutoff')
            ->setParameter('cutoff', $cutoff)
            ->getQuery()
            ->execute();
    }

    public function deleteStaleById(string $id, DateTimeImmutable $cutoff): void
    {
        $this->createQueryBuilder('link')
            ->delete()
            ->where('link.id = :id')
            ->andWhere('link.expiresAt <= :cutoff')
            ->setParameter('id', $id)
            ->setParameter('cutoff', $cutoff)
            ->getQuery()
            ->execute();
    }
}
