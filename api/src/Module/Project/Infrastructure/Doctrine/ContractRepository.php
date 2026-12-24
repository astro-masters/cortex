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
    public function findPage(int $page, int $size, string $query = ''): array
    {
        $builder = $this->createQueryBuilder('contract')
            ->addSelect('customer', 'responsible')
            ->innerJoin('contract.customer', 'customer')
            ->innerJoin('contract.responsible', 'responsible')
            ->where('contract.deletedAt IS NULL')
            ->orderBy('contract.number', 'ASC')
            ->addOrderBy('contract.id', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size);
        if ($query !== '') {
            $builder->andWhere('(LOWER(contract.number) LIKE :query OR LOWER(contract.address) LIKE :query OR LOWER(customer.title) LIKE :query)')
                ->setParameter('query', '%'.mb_strtolower($query).'%');
        }

        return $builder->getQuery()->getResult();
    }

    public function countActive(string $query = ''): int
    {
        $builder = $this->createQueryBuilder('contract')
            ->select('COUNT(contract.id)')
            ->innerJoin('contract.customer', 'customer')
            ->where('contract.deletedAt IS NULL');
        if ($query !== '') {
            $builder->andWhere('(LOWER(contract.number) LIKE :query OR LOWER(contract.address) LIKE :query OR LOWER(customer.title) LIKE :query)')
                ->setParameter('query', '%'.mb_strtolower($query).'%');
        }

        return (int)$builder->getQuery()->getSingleScalarResult();
    }
}
