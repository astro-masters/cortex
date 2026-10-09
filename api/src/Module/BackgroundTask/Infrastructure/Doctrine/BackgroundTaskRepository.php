<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Doctrine;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/** @extends ServiceEntityRepository<BackgroundTask> */
final class BackgroundTaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BackgroundTask::class);
    }

    /** @return list<BackgroundTask> */
    public function findRecentVisibleTo(User $user, bool $viewAll, int $limit = 50): array
    {
        $builder = $this->createQueryBuilder('task')
            ->addOrderBy('task.createdAt', SortDirection::Descending)
            ->setMaxResults($limit);

        if (!$viewAll) {
            $builder
                ->andWhere('task.requestedBy = :user')
                ->setParameter('user', $user);
        }

        return $builder->getQuery()->getResult();
    }
}
