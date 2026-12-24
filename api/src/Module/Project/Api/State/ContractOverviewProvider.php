<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Api\Resource\ContractOverviewResource;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractOverviewRepository;

/** @implements ProviderInterface<ContractOverviewResource> */
final readonly class ContractOverviewProvider implements ProviderInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private ContractDocumentRepository $documents,
        private ContractResourceFactory $resources,
        private ContractOverviewRepository $overview,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?ContractOverviewResource
    {
        $id = $uriVariables['id'] ?? null;
        $contract = is_string($id) ? $this->contracts->findActive($id) : null;
        if ($contract === null) {
            return null;
        }
        $id = $contract->getId()->toRfc4122();
        $summary = $this->overview->forContract($id);
        $documentCount = $this->documents->countByContract($contract);
        $recentDocuments = $this->documents->findRecentByContract($contract, 5);

        return new ContractOverviewResource(
            $id, $summary['versionId'], $summary['versionNumber'],
            $summary['positionCount'], $summary['workCount'], $summary['warehouseCount'], $documentCount,
            array_map($this->resources->document(...), $recentDocuments),
        );
    }
}
