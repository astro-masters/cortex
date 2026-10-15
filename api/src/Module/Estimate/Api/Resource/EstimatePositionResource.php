<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimatePositionRequest;
use Cortex\Module\Estimate\Api\State\EstimatePositionProcessor;
use Cortex\Module\Estimate\Api\State\EstimatePositionProvider;

#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/estimate-versions/{versionId}/positions',
        uriVariables: ['versionId'],
        requirements: ['versionId' => '[0-9a-fA-F-]{36}'],
        paginationEnabled: false,
        security: "is_granted('estimate.view')",
        provider: EstimatePositionProvider::class,
    ),
    new Put(
        uriTemplate: '/estimate-positions/{id}',
        requirements: ['id' => '\\d+'],
        security: "is_granted('estimate.update')",
        input: UpdateEstimatePositionRequest::class,
        processor: EstimatePositionProcessor::class,
    ),
])]
final readonly class EstimatePositionResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public int $id,
        public string $versionId,
        public ?int $parentId,
        public int $sortOrder,
        public string $type,
        public string $externalCode,
        public string $name,
        public ?string $unit,
        public ?string $quantity,
        public ?string $materialTotal,
        public ?string $workTotal,
        public ?string $total,
        public ?string $materialUnitPrice,
        public ?string $workUnitPrice,
        public ?string $note,
    ) {
    }
}
