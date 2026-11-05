<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use Cortex\Module\Inventory\Api\Dto\WarehouseRequest;
use Cortex\Module\Inventory\Api\State\WarehouseProcessor;
use Cortex\Module\Inventory\Api\State\WarehouseProvider;

#[ApiResource(shortName: 'Warehouse', operations: [
    new GetCollection(
        uriTemplate: '/warehouses', paginationItemsPerPage: 30, paginationMaximumItemsPerPage: 100, paginationClientItemsPerPage: true,
        security: "is_granted('inventory.view')", provider: WarehouseProvider::class,
        parameters: ['itemsPerPage' => new QueryParameter(description: 'Количество элементов на странице, от 1 до 100')]
    ),
    new Get(
        uriTemplate: '/warehouses/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')",
        provider: WarehouseProvider::class
    ),
    new Post(
        uriTemplate: '/warehouses',
        status: 201,
        security: "is_granted('inventory.create')",
        input: WarehouseRequest::class,
        processor: WarehouseProcessor::class
    ),
    new Put(
        uriTemplate: '/warehouses/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.update')",
        input: WarehouseRequest::class,
        read: false,
        processor: WarehouseProcessor::class
    ),
    new Delete(
        uriTemplate: '/warehouses/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        status: 204,
        security: "is_granted('inventory.delete')",
        read: false,
        output: false,
        processor: WarehouseProcessor::class
    ),
])]
final readonly class WarehouseResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $title,
        public ?string $description,
        public string $address,
        public ?string $latitude,
        public ?string $longitude,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
        public ?string $contractId,
        public ?string $responsibleUserId,
    ) {
    }
}
