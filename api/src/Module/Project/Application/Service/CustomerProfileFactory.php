<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\Project\Api\Resource\CustomerProfileResource;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisiteType;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;

final readonly class CustomerProfileFactory
{
    public function __construct(private CustomerRequisiteRepository $requisites)
    {
    }

    public function make(Customer $customer): CustomerProfileResource
    {
        $values = [];
        foreach ($this->requisites->findByCustomer($customer) as $requisite) {
            $values[$requisite->getType()->value] = $requisite->getValue();
        }

        return new CustomerProfileResource(
            $customer->getId()->toRfc4122(), $customer->getTitle(),
            $values[CustomerRequisiteType::Inn->value] ?? null,
            $customer->getKpp(),
            $values[CustomerRequisiteType::Ogrn->value] ?? null,
            $customer->getLegalAddress(), $customer->getContactName(), $customer->getPhone(), $customer->getEmail(),
        );
    }
}
