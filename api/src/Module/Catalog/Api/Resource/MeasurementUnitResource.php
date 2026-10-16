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
use Cortex\Module\Catalog\Api\Dto\MeasurementUnitRequest;
use Cortex\Module\Catalog\Api\State\MeasurementUnitProcessor;
use Cortex\Module\Catalog\Api\State\MeasurementUnitProvider;

#[ApiResource(shortName: 'MeasurementUnit', operations: [
    new GetCollection(
        uriTemplate: '/measurement-units',
        paginationItemsPerPage: 30,
        paginationMaximumItemsPerPage: 100,
        paginationClientItemsPerPage: true,
        security: "is_granted('catalog.view')",
        provider: MeasurementUnitProvider::class,
        parameters: ['itemsPerPage' => new QueryParameter(description: 'Количество элементов на странице, от 1 до 100')]
    ),
    new Get(uriTemplate: '/measurement-units/{id}', security: "is_granted('catalog.view')", provider: MeasurementUnitProvider::class),
    new Post(
        uriTemplate: '/measurement-units',
        status: 201,
        security: "is_granted('catalog.create')",
        input: MeasurementUnitRequest::class,
        processor: MeasurementUnitProcessor::class
    ),
    new Put(
        uriTemplate: '/measurement-units/{id}',
        security: "is_granted('catalog.update')",
        input: MeasurementUnitRequest::class,
        read: false,
        processor: MeasurementUnitProcessor::class
    ),
    new Delete(
        uriTemplate: '/measurement-units/{id}',
        status: 204,
        security: "is_granted('catalog.delete')",
        read: false,
        output: false,
        processor: MeasurementUnitProcessor::class
    ),
])]
final readonly class MeasurementUnitResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $code,
        public string $title,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
    ) {
    }
}
