<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Project\Api\Resource\ContractOverviewResource;
use Cortex\Module\Project\Application\Service\ContractResourceFactory;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractDocumentRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Doctrine\DBAL\Connection;

/** @implements ProviderInterface<ContractOverviewResource> */
final readonly class ContractOverviewProvider implements ProviderInterface
{
    public function __construct(
        private ContractRepository $contracts,
        private ContractDocumentRepository $documents,
        private ContractResourceFactory $resources,
        private Connection $connection,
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
        $version = $this->connection->fetchAssociative(
            'SELECT v.id, v.number FROM estimate_version v JOIN estimate e ON e.id = v.estimate_id WHERE e.contract_id = :contract ORDER BY v.number DESC LIMIT 1',
            ['contract' => $id],
        );
        $versionId = $version === false ? null : (string)$version['id'];
        $positions = $versionId === null ? 0 : (int)$this->connection->fetchOne('SELECT COUNT(*) FROM estimate_position WHERE version_id = :version', ['version' => $versionId]);
        $works = $versionId === null ? 0 : (int)$this->connection->fetchOne(
            'SELECT COUNT(*) FROM estimate_position_work pw JOIN estimate_position p ON p.id = pw.estimate_position_id WHERE p.version_id = :version',
            ['version' => $versionId],
        );
        $warehouses = (int)$this->connection->fetchOne('SELECT COUNT(*) FROM inventory_warehouse WHERE contract_id = :contract AND deleted_at IS NULL', ['contract' => $id]);
        $documents = $this->documents->findByContract($contract);

        return new ContractOverviewResource(
            $id, $versionId, $version === false ? null : (int)$version['number'],
            $positions, $works, $warehouses, count($documents),
            array_map($this->resources->document(...), array_slice($documents, 0, 5)),
        );
    }
}
