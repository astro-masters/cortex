<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Domain\Entity;

use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Doctrine\ORM\Mapping as ORM;
use DomainException;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: CustomerRequisiteRepository::class)]
#[ORM\Table(name: 'project_customer_requisite')]
#[ORM\UniqueConstraint(name: 'uniq_customer_requisite_type', columns: ['customer_id', 'type'])]
class CustomerRequisite
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', nullable: false, onDelete: 'CASCADE')]
    private Customer $customer;

    #[ORM\Column(length: 32, enumType: CustomerRequisiteType::class)]
    private CustomerRequisiteType $type;

    #[ORM\Column(length: 1000)]
    private string $value;

    public function __construct(Customer $customer, CustomerRequisiteType $type, string $value)
    {
        $value = trim($value);
        if ($value === '') {
            throw new DomainException('Значение реквизита не может быть пустым.');
        }
        $this->id = Uuid::v7();
        $this->customer = $customer;
        $this->type = $type;
        $this->value = $value;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getType(): CustomerRequisiteType
    {
        return $this->type;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function updateValue(string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            throw new DomainException('Значение реквизита не может быть пустым.');
        }
        $this->value = $value;
    }
}
