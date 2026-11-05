<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Inventory\Api\State\ProductStockMovementProvider;

#[ApiResource(shortName: 'ProductStockMovement', operations: [
    new GetCollection(
        uriTemplate: '/products/{productId}/inventory-movements',
        uriVariables: ['productId'],
        requirements: ['productId' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')",
        provider: ProductStockMovementProvider::class,
    ),
])]
final readonly class ProductStockMovementResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $documentId,
        public string $documentNumber,
        public string $documentDate,
        public string $warehouseTitle,
        public string $quantityDelta,
        public string $documentType,
        public string $actorName,
        public string $createdAt,
        public ?string $destinationWarehouseTitle,
    ) {
    }
}
