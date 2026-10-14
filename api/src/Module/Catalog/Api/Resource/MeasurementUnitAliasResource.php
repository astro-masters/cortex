<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Catalog\Api\Dto\MeasurementUnitAliasRequest;
use Cortex\Module\Catalog\Api\State\MeasurementUnitAliasProcessor;
use Cortex\Module\Catalog\Api\State\MeasurementUnitAliasProvider;

#[ApiResource(shortName: 'MeasurementUnitAlias', operations: [
    new GetCollection(
        uriTemplate: '/measurement-units/{unitId}/aliases',
        uriVariables: ['unitId'],
        security: "is_granted('catalog.view')",
        provider: MeasurementUnitAliasProvider::class
    ),
    new Post(
        uriTemplate: '/measurement-units/{unitId}/aliases',
        uriVariables: ['unitId'],
        status: 201,
        security: "is_granted('catalog.create')",
        input: MeasurementUnitAliasRequest::class,
        processor: MeasurementUnitAliasProcessor::class
    ),
    new Delete(
        uriTemplate: '/measurement-units/{unitId}/aliases/{id}',
        uriVariables: ['unitId', 'id'],
        status: 204,
        security: "is_granted('catalog.delete')",
        read: false,
        output: false,
        processor: MeasurementUnitAliasProcessor::class
    ),
])]
final readonly class MeasurementUnitAliasResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $unitId,
        public string $alias,
    ) {
    }
}
