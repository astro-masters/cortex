<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Estimate\Api\Resource\ContractEstimateResource;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;

/** @implements ProviderInterface<ContractEstimateResource> */
final readonly class ContractEstimateProvider implements ProviderInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private EstimateRepository $estimates,
        private EstimateVersionRepository $versions,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?ContractEstimateResource
    {
        $id = $uriVariables['contractId'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;
        if ($contract === null) {
            return null;
        }
        $estimate = $this->estimates->findByContract($contract);
        if ($estimate === null) {
            return null;
        }
        $version = $this->versions->findLatest($estimate);
        if ($version === null) {
            return null;
        }

        return new ContractEstimateResource(
            $estimate->getId()->toRfc4122(),
            $contract->getId()->toRfc4122(),
            $estimate->getName(),
            $version->getId()->toRfc4122(),
            $version->getNumber(),
            $version->getCreatedAt()->format(DATE_ATOM),
        );
    }
}
