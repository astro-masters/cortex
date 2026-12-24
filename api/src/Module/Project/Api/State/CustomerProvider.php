<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Application\Service\CustomerResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Cortex\Shared\Api\State\CollectionPage;
use Cortex\Shared\Api\State\ResourcePaginator;

/** @implements ProviderInterface<object> */
final readonly class CustomerProvider implements ProviderInterface
{
    public function __construct(private CustomerRepository $customers, private CustomerResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $pagination = CollectionPage::fromRequest($context['request'] ?? null);

            return new ResourcePaginator(
                array_map($this->resources->customer(...), $this->customers->findPage($pagination->page, $pagination->size)),
                $pagination->page,
                $pagination->size,
                $this->customers->countActive(),
            );
        }
        $id = $uriVariables['id'] ?? null;
        $customer = is_string($id) ? $this->customers->findActive($id) : null;

        return $customer === null ? null : $this->resources->customer($customer);
    }
}
