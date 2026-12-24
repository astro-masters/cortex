<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;

final readonly class ContractOverviewRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return array{versionId: ?string, versionNumber: ?int, positionCount: int, workCount: int, warehouseCount: int} */
    public function forContract(string $contractId): array
    {
        $version = $this->connection->fetchAssociative(
            'SELECT v.id, v.number FROM estimate_version v JOIN estimate e ON e.id = v.estimate_id WHERE e.contract_id = :contract ORDER BY v.number DESC LIMIT 1',
            ['contract' => $contractId],
        );
        $versionId = $version === false ? null : (string)$version['id'];
        $positions = $versionId === null
            ? 0
            : (int)$this->connection->fetchOne(
                'SELECT COUNT(*) FROM estimate_position WHERE version_id = :version',
                ['version' => $versionId],
            );
        $works = $versionId === null
            ? 0
            : (int)$this->connection->fetchOne(
                'SELECT COUNT(*) FROM estimate_position_work pw JOIN estimate_position p ON p.id = pw.estimate_position_id WHERE p.version_id = :version',
                ['version' => $versionId],
            );
        $warehouses = (int)$this->connection->fetchOne(
            'SELECT COUNT(*) FROM inventory_warehouse WHERE contract_id = :contract AND deleted_at IS NULL',
            ['contract' => $contractId],
        );

        return [
            'versionId' => $versionId,
            'versionNumber' => $version === false ? null : (int)$version['number'],
            'positionCount' => $positions,
            'workCount' => $works,
            'warehouseCount' => $warehouses,
        ];
    }
}
