<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Inventory\Api\Dto\WarehouseZoneRequest;
use Cortex\Module\Inventory\Api\State\WarehouseZoneProvider;
use Cortex\Module\Inventory\Api\State\WarehouseZoneProcessor;

#[ApiResource(operations: [
    new GetCollection(uriTemplate: '/warehouse-zones', paginationEnabled: false, security: "is_granted('inventory.view')", provider: WarehouseZoneProvider::class),
    new Post(uriTemplate: '/warehouse-zones', status: 201, security: "is_granted('inventory.create')", input: WarehouseZoneRequest::class, processor: WarehouseZoneProcessor::class),
])]
final readonly class WarehouseZoneResource
{
    public function __construct(#[ApiProperty(identifier: true)] public string $id, public string $code, public string $title, public ?string $warehouseId) {}
}
