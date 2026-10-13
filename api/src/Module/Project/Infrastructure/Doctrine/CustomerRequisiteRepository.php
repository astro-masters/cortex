<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Doctrine;

use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<CustomerRequisite> */
final class CustomerRequisiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomerRequisite::class);
    }

    /** @return list<CustomerRequisite> */
    public function findByCustomer(Customer $customer): array
    {
        return $this->findBy(['customer' => $customer], ['type' => 'ASC']);
    }

    public function findByIdAndCustomer(string $id, Customer $customer): ?CustomerRequisite
    {
        return Uuid::isValid($id) ? $this->findOneBy(['id' => Uuid::fromString($id), 'customer' => $customer]) : null;
    }

    public function hasType(Customer $customer, \Cortex\Module\Project\Domain\Entity\CustomerRequisiteType $type): bool
    {
        return $this->count(['customer' => $customer, 'type' => $type]) > 0;
    }
}
