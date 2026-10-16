<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Doctrine;

use Carbon\CarbonImmutable;
use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/** @extends ServiceEntityRepository<OutboxMessage> */
final class OutboxMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutboxMessage::class);
    }

    /** @return list<OutboxMessage> */
    public function findPending(int $limit): array
    {
        return $this->createQueryBuilder('message')
            ->andWhere('message.publishedAt IS NULL')
            ->andWhere('message.availableAt <= :now')
            ->setParameter('now', CarbonImmutable::now('UTC'))
            ->addOrderBy('message.createdAt', SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
