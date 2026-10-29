<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Inventory\Api\State\InventoryBalanceProvider;

#[ApiResource(shortName: 'InventoryBalance', operations: [
    new GetCollection(
        uriTemplate: '/inventory-balances',
        security: "is_granted('inventory.view')",
        provider: InventoryBalanceProvider::class,
    ),
])]
final readonly class InventoryBalanceResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $productId,
        public string $productTitle,
        public string $metricId,
        public string $metricTitle,
        public string $quantity,
        public int $warehouseCount,
        public string $warehouseTitles,
        public string $contractNumbers,
    ) {
    }
}
