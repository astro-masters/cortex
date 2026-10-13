<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;

/** @implements ProviderInterface<object> */
final readonly class ContractProvider implements ProviderInterface
{
    public function __construct(private ContractRepository $contracts, private ContractResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            return array_map($this->resources->contract(...), $this->contracts->findAllActive());
        }

        $id = $uriVariables['id'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;

        return $contract === null ? null : $this->resources->contract($contract);
    }
}
