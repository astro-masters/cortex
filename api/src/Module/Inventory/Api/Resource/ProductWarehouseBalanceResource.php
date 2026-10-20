<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Inventory\Api\State\ProductWarehouseBalanceProvider;

#[ApiResource(shortName: 'ProductWarehouseBalance', operations: [
    new GetCollection(
        uriTemplate: '/products/{productId}/inventory-balances',
        uriVariables: ['productId'],
        requirements: ['productId' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')",
        provider: ProductWarehouseBalanceProvider::class,
    ),
])]
final readonly class ProductWarehouseBalanceResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $warehouseId,
        public string $warehouseTitle,
        public string $quantity,
    ) {
    }
}
