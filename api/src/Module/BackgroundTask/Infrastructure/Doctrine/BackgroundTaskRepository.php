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
            ->addOrderBy('task.id', SortDirection::Descending)
            ->setMaxResults($limit);

        if (!$viewAll) {
            $builder
                ->andWhere('task.requestedBy = :user')
                ->setParameter('user', $user);
        }

        $ids = $builder->select('task.id')->getQuery()->getSingleColumnResult();
        if ($ids === []) {
            return [];
        }

        $tasks = $this->createQueryBuilder('task')
            ->addSelect('attempt')
            ->leftJoin('task.attempts', 'attempt')
            ->andWhere('task.id IN (:ids)')
            ->addOrderBy('task.createdAt', SortDirection::Descending)
            ->addOrderBy('task.id', SortDirection::Descending)
            ->addOrderBy('attempt.number', SortDirection::Ascending)
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $tasksById = [];
        foreach ($tasks as $task) {
            $tasksById[(string)$task->getId()] = $task;
        }

        return array_map('strval', $ids)
                |> (static fn($x) => array_map(static fn(string $id): BackgroundTask => $tasksById[$id], $x,))
                |> array_values(...);
    }
}
