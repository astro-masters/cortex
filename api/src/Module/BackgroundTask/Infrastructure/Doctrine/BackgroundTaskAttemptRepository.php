<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Doctrine;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTaskAttempt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<BackgroundTaskAttempt> */
final class BackgroundTaskAttemptRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BackgroundTaskAttempt::class);
    }

    public function findByMessageId(Uuid $messageId): ?BackgroundTaskAttempt
    {
        return $this->findOneBy(['messageId' => $messageId]);
    }
}
