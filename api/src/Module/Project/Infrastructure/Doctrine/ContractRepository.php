<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Doctrine;

use Cortex\Module\Project\Domain\Entity\Contract;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<Contract> */
final class ContractRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contract::class);
    }

    public function findActive(string $id): ?Contract
    {
        return Uuid::isValid($id) ? $this->findOneBy(['id' => Uuid::fromString($id), 'deletedAt' => null]) : null;
    }

    /** @return list<Contract> */
    public function findPage(int $page, int $size): array
    {
        return $this->createQueryBuilder('contract')
            ->addSelect('customer')
            ->innerJoin('contract.customer', 'customer')
            ->where('contract.deletedAt IS NULL')
            ->orderBy('contract.number', 'ASC')
            ->addOrderBy('contract.id', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size)
            ->getQuery()
            ->getResult();
    }

    public function countActive(): int
    {
        return (int)$this->createQueryBuilder('contract')
            ->select('COUNT(contract.id)')
            ->where('contract.deletedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
