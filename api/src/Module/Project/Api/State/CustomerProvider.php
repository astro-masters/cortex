<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Application\Service\CustomerResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Cortex\Shared\Api\State\ResourcePaginator;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<object> */
final readonly class CustomerProvider implements ProviderInterface
{
    public function __construct(private CustomerRepository $customers, private CustomerResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            $page = $request instanceof Request ? max(1, $request->query->getInt('page', 1)) : 1;
            $size = $request instanceof Request ? min(100, max(1, $request->query->getInt('itemsPerPage', 30))) : 30;

            return new ResourcePaginator(
                array_map($this->resources->customer(...), $this->customers->findPage($page, $size)),
                $page,
                $size,
                $this->customers->countActive(),
            );
        }
        $id = $uriVariables['id'] ?? null;
        $customer = is_string($id) ? $this->customers->findActive($id) : null;

        return $customer === null ? null : $this->resources->customer($customer);
    }
}
