<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Cortex\Shared\Api\State\ResourcePaginator;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<object> */
final readonly class ContractProvider implements ProviderInterface
{
    public function __construct(private ContractRepository $contracts, private ContractResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            $page = $request instanceof Request ? max(1, $request->query->getInt('page', 1)) : 1;
            $size = $request instanceof Request ? min(100, max(1, $request->query->getInt('itemsPerPage', 30))) : 30;
            $query = $request instanceof Request ? trim((string)$request->query->get('query', '')) : '';

            return new ResourcePaginator(
                array_map($this->resources->contract(...), $this->contracts->findPage($page, $size, $query)),
                $page,
                $size,
                $this->contracts->countActive($query),
            );
        }

        $id = $uriVariables['id'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;

        return $contract === null ? null : $this->resources->contract($contract);
    }
}
