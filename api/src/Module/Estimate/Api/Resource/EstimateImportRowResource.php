<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Estimate\Api\State\EstimateImportRowProvider;

#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/estimate-imports/{importId}/rows',
        uriVariables: ['importId'],
        requirements: ['importId' => '[0-9a-fA-F-]{36}'],
        paginationEnabled: false,
        security: "is_granted('estimate.view')",
        name: 'Estimate.ImportCollection',
        provider: EstimateImportRowProvider::class
    ),
])]
final readonly class EstimateImportRowResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public int $id,
        public ?int $parentId,
        public int $excelRow,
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
        public ?string $executionUnitPrice,
        public ?string $auxiliaryMaterialsUnitPrice,
        public ?string $note,
        public ?string $accountMethod,
        public bool $isNominalMaterial,
        public ?string $metricRate,
        public ?string $resolvedMetricId,
        public ?string $catalogProductId,
        public ?string $catalogProductStatus,
        public ?string $catalogProductReason,
        public ?string $catalogMetricRate,
        public ?string $catalogRateDecision,
        public ?string $catalogTargetMetricRate,
    ) {
    }
}
