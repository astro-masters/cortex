<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Application\Service;

use Cortex\Module\Project\Api\Resource\CustomerRequisiteResource;
use Cortex\Module\Project\Api\Resource\CustomerResource;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;

final class CustomerResourceFactory
{
    public function customer(Customer $customer): CustomerResource
    {
        return new CustomerResource(
            $customer->getId()->toRfc4122(),
            $customer->getTitle(),
            $customer->getCreatedAt()->format(DATE_ATOM),
            $customer->getUpdatedAt()->format(DATE_ATOM),
            $customer->getUserCreated()->getId()->toRfc4122(),
            $customer->getUserUpdated()->getId()->toRfc4122()
        );
    }

    public function requisite(CustomerRequisite $requisite): CustomerRequisiteResource
    {
        return new CustomerRequisiteResource(
            $requisite->getId()->toRfc4122(),
            $requisite->getCustomer()->getId()->toRfc4122(),
            $requisite->getType()->value,
            $requisite->getValue()
        );
    }
}
