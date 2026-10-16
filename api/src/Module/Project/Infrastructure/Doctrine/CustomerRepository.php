<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Doctrine;

use Cortex\Module\Project\Domain\Entity\Customer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<Customer> */
final class CustomerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Customer::class);
    }

    public function findActive(string $id): ?Customer
    {
        return Uuid::isValid($id) ? $this->findOneBy(['id' => Uuid::fromString($id), 'deletedAt' => null]) : null;
    }

    /** @return list<Customer> */
    public function findPage(int $page, int $size): array
    {
        return $this->createQueryBuilder('customer')
            ->where('customer.deletedAt IS NULL')
            ->orderBy('customer.title', 'ASC')
            ->addOrderBy('customer.id', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size)
            ->getQuery()
            ->getResult();
    }

    public function countActive(): int
    {
        return (int)$this->createQueryBuilder('customer')
            ->select('COUNT(customer.id)')
            ->where('customer.deletedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
