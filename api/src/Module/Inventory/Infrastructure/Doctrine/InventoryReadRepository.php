<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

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
}
