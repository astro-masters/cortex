<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Inventory\Api\Dto\InventoryTransferRequest;
use Cortex\Module\Inventory\Api\State\InventoryTransferProcessor;

#[ApiResource(shortName: 'InventoryTransfer', operations: [
    new Post(uriTemplate: '/inventory-transfers', status: 201, security: "is_granted('inventory.update')", input: InventoryTransferRequest::class, processor: InventoryTransferProcessor::class),
])]
final readonly class InventoryTransferResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $productId,
        public string $sourceWarehouseId,
        public string $destinationWarehouseId,
        public string $quantity,
        public string $createdAt,
        public string $actorId,
        public string $actorName,
    ) {
    }
}
