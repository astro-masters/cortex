<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Carbon\CarbonImmutable;
use Cortex\Module\Identity\Domain\Entity\RefreshSession;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<RefreshSession> */
final class RefreshSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshSession::class);
    }

    public function findByToken(string $token): ?RefreshSession
    {
        return $this->findOneBy(['tokenHash' => hash('sha256', $token)]);
    }

    public function revokeAll(User $user): void
    {
        $now = CarbonImmutable::now('UTC');
        $this->createQueryBuilder('s')
            ->update()
            ->set('s.revokedAt', ':now')
            ->where('s.user = :user')
            ->andWhere('s.revokedAt IS NULL')
            ->setParameter('now', $now)
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}
