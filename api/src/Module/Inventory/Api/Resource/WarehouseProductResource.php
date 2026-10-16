<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Inventory\Api\State\WarehouseProductProvider;

#[ApiResource(shortName: 'WarehouseProduct', operations: [
    new GetCollection(uriTemplate: '/warehouses/{warehouseId}/products', uriVariables: ['warehouseId'], requirements: ['warehouseId' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')", provider: WarehouseProductProvider::class),
    new GetCollection(uriTemplate: '/warehouses/{warehouseId}/balances', uriVariables: ['warehouseId'], requirements: ['warehouseId' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')", provider: WarehouseProductProvider::class),
])]
final readonly class WarehouseProductResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $warehouseId,
        public string $productId,
        public string $productTitle,
        public string $metricId,
        public string $metricTitle,
        public string $quantity,
    ) {
    }
}
