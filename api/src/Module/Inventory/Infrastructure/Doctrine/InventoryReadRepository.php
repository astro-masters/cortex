<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Shared\Api\Grid\GridQuery;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final readonly class InventoryReadRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findWarehouseProducts(string $warehouseId, int $page, int $size): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT wp.id AS id, wp.warehouse_id, wp.product_id, p.title AS product_title, p.metric_id, m.title AS metric_title, COALESCE(b.quantity, 0.0000) AS quantity '
            .'FROM inventory_warehouse_product wp JOIN catalog_product p ON p.id = wp.product_id JOIN catalog_measurement_unit m ON m.id = p.metric_id '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id WHERE wp.warehouse_id = :warehouse '
            .'ORDER BY p.title ASC LIMIT :limit OFFSET :offset',
            ['warehouse' => $warehouseId, 'limit' => $size, 'offset' => ($page - 1) * $size],
            ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER],
        );
    }

    public function countWarehouseProducts(string $warehouseId): int
    {
        return (int)$this->connection->fetchOne(
            'SELECT COUNT(*) FROM inventory_warehouse_product WHERE warehouse_id = :warehouse',
            ['warehouse' => $warehouseId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function findBalanceGridPage(GridQuery $grid): array
    {
        [$where, $parameters] = $this->balanceGridConditions($grid);
        $sort = [
            'productTitle' => 'p.title',
            'metricTitle' => 'm.title',
            'quantity' => 'SUM(COALESCE(b.quantity, 0.0000))',
            'warehouseCount' => 'COUNT(DISTINCT w.id) FILTER (WHERE COALESCE(b.quantity, 0.0000) > 0)',
        ];
        $order = [];
        foreach ($grid->sort as $field => $direction) {
            $order[] = $sort[$field].' '.$direction;
        }
        if ($order === []) {
            $order = ['p.title ASC'];
        }
        $order[] = 'p.id ASC';

        return $this->connection->fetchAllAssociative(
            'SELECT p.id AS product_id, p.title AS product_title, p.metric_id, m.title AS metric_title, '
            .'SUM(COALESCE(b.quantity, 0.0000)) AS quantity, '
            .'COUNT(DISTINCT w.id) FILTER (WHERE COALESCE(b.quantity, 0.0000) > 0) AS warehouse_count, '
            .'COALESCE(string_agg(DISTINCT w.title, \' · \' ORDER BY w.title) FILTER (WHERE COALESCE(b.quantity, 0.0000) > 0), \'\') AS warehouse_titles, '
            .'COALESCE(string_agg(DISTINCT c.number, \' · \' ORDER BY c.number) FILTER (WHERE COALESCE(b.quantity, 0.0000) > 0), \'\') AS contract_numbers '
            .'FROM inventory_warehouse_product wp JOIN catalog_product p ON p.id = wp.product_id '
            .'JOIN catalog_measurement_unit m ON m.id = p.metric_id JOIN inventory_warehouse w ON w.id = wp.warehouse_id '
            .'LEFT JOIN project_contract c ON c.id = w.contract_id '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id '
            .$where.' GROUP BY p.id, p.title, p.metric_id, m.title ORDER BY '.implode(', ', $order)
            .' LIMIT :limit OFFSET :offset',
            $parameters + ['limit' => $grid->perPage, 'offset' => ($grid->page - 1) * $grid->perPage],
            ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER],
        );
    }

    public function countBalanceGrid(GridQuery $grid): int
    {
        [$where, $parameters] = $this->balanceGridConditions($grid);

        return (int)$this->connection->fetchOne(
            'SELECT COUNT(DISTINCT p.id) FROM inventory_warehouse_product wp '
            .'JOIN catalog_product p ON p.id = wp.product_id JOIN inventory_warehouse w ON w.id = wp.warehouse_id '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id '.$where,
            $parameters,
        );
    }

    /** @return list<array<string, mixed>> */
    public function findProductBalances(string $productId): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT w.id AS warehouse_id, w.title AS warehouse_title, COALESCE(b.quantity, 0.0000) AS quantity '
            .'FROM inventory_warehouse_product wp JOIN inventory_warehouse w ON w.id = wp.warehouse_id '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id '
            .'WHERE wp.product_id = :product AND w.deleted_at IS NULL ORDER BY w.title ASC',
            ['product' => $productId],
        );
    }

    /**
     * @param list<string> $productIds
     * @return array<string, string>
     */
    public function findProductQuantities(array $productIds): array
    {
        $productIds = array_values(array_unique($productIds));
        if ($productIds === []) {
            return [];
        }

        $parameters = [];
        $placeholders = [];
        foreach ($productIds as $index => $productId) {
            $key = 'product_'.$index;
            $placeholders[] = ':'.$key;
            $parameters[$key] = $productId;
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT wp.product_id, SUM(COALESCE(b.quantity, 0.0000)) AS quantity '
            .'FROM inventory_warehouse_product wp '
            .'JOIN inventory_warehouse w ON w.id = wp.warehouse_id AND w.deleted_at IS NULL '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id '
            .'WHERE wp.product_id IN ('.implode(', ', $placeholders).') '
            .'GROUP BY wp.product_id',
            $parameters,
        );

        $quantities = [];
        foreach ($rows as $row) {
            $quantities[(string)$row['product_id']] = (string)$row['quantity'];
        }

        return $quantities;
    }

    /** @return array<string, mixed>|null */
    public function findProductBalanceDetails(string $productId): ?array
    {
        return $this->connection->fetchAssociative(
            'SELECT p.id AS product_id, p.title AS product_title, m.title AS metric_title, '
            .'COALESCE(SUM(b.quantity), 0.0000) AS quantity '
            .'FROM catalog_product p JOIN catalog_measurement_unit m ON m.id = p.metric_id '
            .'LEFT JOIN inventory_warehouse_product wp ON wp.product_id = p.id '
            .'LEFT JOIN inventory_warehouse w ON w.id = wp.warehouse_id AND w.deleted_at IS NULL '
            .'LEFT JOIN inventory_stock_balance b ON b.warehouse_product_id = wp.id '
            .'WHERE p.id = :product GROUP BY p.id, p.title, m.title',
            ['product' => $productId],
        ) ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function findProductMovements(string $productId, int $limit = 20): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT sm.id AS id, d.id AS document_id, d.number AS document_number, '
            .'TO_CHAR(d.document_date, \'DD.MM.YYYY\') AS document_date, w.title AS warehouse_title, '
            .'sm.quantity_delta, d.type AS document_type, u.fio AS actor_name, TO_CHAR(sm.created_at, \'YYYY-MM-DD"T"HH24:MI:SS"Z"\') AS created_at, NULL AS destination_warehouse_title '
            .'FROM inventory_stock_movement sm JOIN inventory_warehouse_product wp ON wp.id = sm.warehouse_product_id '
            .'JOIN inventory_warehouse w ON w.id = wp.warehouse_id '
            .'JOIN inventory_document_line dl ON dl.id = sm.document_line_id '
            .'JOIN inventory_document d ON d.id = dl.document_id JOIN identity_user u ON u.id = sm.actor_id '
            .'WHERE wp.product_id = :product AND w.deleted_at IS NULL '
            .'UNION ALL SELECT -t.id AS id, t.id, \'Перемещение #\' || t.id, TO_CHAR(t.created_at, \'DD.MM.YYYY\'), sw.title, t.quantity, \'transfer\', u.fio, TO_CHAR(t.created_at, \'YYYY-MM-DD"T"HH24:MI:SS"Z"\'), dw.title FROM inventory_stock_transfer t JOIN inventory_warehouse sw ON sw.id = t.source_warehouse_id JOIN inventory_warehouse dw ON dw.id = t.destination_warehouse_id JOIN identity_user u ON u.id = t.actor_id WHERE t.product_id = :product '
            .'ORDER BY created_at DESC, id DESC LIMIT :limit',
            ['product' => $productId, 'limit' => $limit],
            ['limit' => ParameterType::INTEGER],
        );
    }

    /** @return array{string, array<string, mixed>} */
    private function balanceGridConditions(GridQuery $grid): array
    {
        $conditions = ['w.deleted_at IS NULL'];
        $parameters = [];
        if (isset($grid->filters['query'])) {
            $conditions[] = 'p.title ILIKE :query';
            $parameters['query'] = '%'.$grid->filters['query'].'%';
        }
        if (isset($grid->filters['contractId'])) {
            $conditions[] = 'w.contract_id = :contract';
            $parameters['contract'] = $grid->filters['contractId'];
        }
        if (isset($grid->filters['warehouseId'])) {
            $conditions[] = 'w.id = :warehouse';
            $parameters['warehouse'] = $grid->filters['warehouseId'];
        }
        if (($grid->filters['positive'] ?? '') === 'true') {
            $conditions[] = 'COALESCE(b.quantity, 0.0000) > 0';
        }

        return ['WHERE '.implode(' AND ', $conditions), $parameters];
    }
}
