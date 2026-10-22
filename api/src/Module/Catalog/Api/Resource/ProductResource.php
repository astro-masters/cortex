<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use Cortex\Module\Catalog\Api\Dto\ProductRequest;
use Cortex\Module\Catalog\Api\Dto\ProductUpdateRequest;
use Cortex\Module\Catalog\Api\State\ProductProcessor;
use Cortex\Module\Catalog\Api\State\ProductProvider;

#[ApiResource(shortName: 'CatalogProduct', operations: [
    new GetCollection(
        uriTemplate: '/products',
        paginationItemsPerPage: 30,
        paginationMaximumItemsPerPage: 100,
        paginationClientItemsPerPage: true,
        security: "is_granted('catalog.view')",
        provider: ProductProvider::class,
        parameters: [
            'title' => new QueryParameter(description: 'Поиск по названию товара'),
            'metricId' => new QueryParameter(description: 'Фильтр по идентификатору единицы измерения'),
        ]
    ),
    new Get(uriTemplate: '/products/{id}', security: "is_granted('catalog.view')", provider: ProductProvider::class),
    new Post(uriTemplate: '/products', status: 201, security: "is_granted('catalog.create')", input: ProductRequest::class, processor: ProductProcessor::class),
    new Put(
        uriTemplate: '/products/{id}',
        security: "is_granted('catalog.update')",
        input: ProductUpdateRequest::class,
        read: false,
        processor: ProductProcessor::class
    ),
    new Delete(
        uriTemplate: '/products/{id}',
        status: 204,
        security: "is_granted('catalog.delete')",
        output: false,
        read: false,
        processor: ProductProcessor::class
    ),
])]
final readonly class ProductResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $title,
        public string $metricId,
        public string $metricTitle,
        public string $metricRate,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
        public ?string $quantity = null,
    ) {
    }
}
