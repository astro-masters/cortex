<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Api\Resource\CustomerRequisiteResource;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Module\Project\Application\Service\CustomerResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class CustomerRequisiteProvider implements ProviderInterface
{
    public function __construct(
        private CustomerRepository $customers,
        private CustomerRequisiteRepository $requisites,
        private CustomerResourceFactory $resources
    ) {
    }

    /** @return list<CustomerRequisiteResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['customerId'] ?? null;
        $customer = is_string($id) ? $this->customers->findActive($id) : null;
        if ($customer === null) {
            throw new ProjectException('Заказчик не найден.', Response::HTTP_NOT_FOUND, 'customer_not_found');
        }

        return array_map($this->resources->requisite(...), $this->requisites->findByCustomer($customer));
    }
}
