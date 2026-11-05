<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Application\Service\CustomerProfileFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<object> */
final readonly class CustomerProfileProvider implements ProviderInterface
{
    public function __construct(private CustomerRepository $customers, private CustomerProfileFactory $factory)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        $id = $uriVariables['id'] ?? null;
        $customer = is_string($id) && Uuid::isValid($id) ? $this->customers->find(Uuid::fromString($id)) : null;

        return $customer === null ? null : $this->factory->make($customer);
    }
}
