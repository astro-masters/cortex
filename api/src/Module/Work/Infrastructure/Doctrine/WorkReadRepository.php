<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;

final readonly class WorkReadRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findPage(int $page, int $size, ?string $estimateVersionId): array
    {
        $where = $estimateVersionId === null ? '' : ' WHERE v.id = :version';

        return $this->connection->fetchAllAssociative(
            'SELECT w.id, w.title, w.metric_id, m.title AS metric_title, w.planned_quantity, '
            .'w.execution_unit_price, w.auxiliary_materials_unit_price, w.status, w.created_at, w.updated_at, '
            .'w.user_created_id, p.id AS estimate_position_id, p.external_code, p.note, v.id AS estimate_version_id, v.number AS estimate_version_number '
            .'FROM work_item w JOIN catalog_measurement_unit m ON m.id = w.metric_id '
            .'JOIN estimate_position_work pw ON pw.work_id = w.id '
            .'JOIN estimate_position p ON p.id = pw.estimate_position_id '
            .'JOIN estimate_version v ON v.id = p.version_id'.$where
            .' ORDER BY v.number DESC, p.sort_order ASC LIMIT :limit OFFSET :offset',
            ['version' => $estimateVersionId, 'limit' => $size, 'offset' => ($page - 1) * $size],
            ['limit' => \Doctrine\DBAL\ParameterType::INTEGER, 'offset' => \Doctrine\DBAL\ParameterType::INTEGER],
        );
    }

    /** @return array<string, mixed>|null */
    public function findById(string $id): ?array
    {
        return $this->connection->fetchAssociative(
            'SELECT w.id, w.title, w.metric_id, m.title AS metric_title, w.planned_quantity, '
            .'w.execution_unit_price, w.auxiliary_materials_unit_price, w.status, w.created_at, w.updated_at, '
            .'w.user_created_id, p.id AS estimate_position_id, p.external_code, p.note, v.id AS estimate_version_id, v.number AS estimate_version_number '
            .'FROM work_item w JOIN catalog_measurement_unit m ON m.id = w.metric_id '
            .'JOIN estimate_position_work pw ON pw.work_id = w.id '
            .'JOIN estimate_position p ON p.id = pw.estimate_position_id '
            .'JOIN estimate_version v ON v.id = p.version_id WHERE w.id = :id',
            ['id' => $id],
        ) ? : null;
    }

    public function count(?string $estimateVersionId): int
    {
        $where = $estimateVersionId === null ? '' : ' WHERE v.id = :version';

        return (int)$this->connection->fetchOne(
            'SELECT COUNT(*) FROM estimate_position_work pw '
            .'JOIN estimate_position p ON p.id = pw.estimate_position_id '
            .'JOIN estimate_version v ON v.id = p.version_id'.$where,
            ['version' => $estimateVersionId],
        );
    }
}
