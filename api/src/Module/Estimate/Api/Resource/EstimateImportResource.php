<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Estimate\Api\Dto\CreateEstimateImportRequest;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimateImportRowRequest;
use Cortex\Module\Estimate\Api\State\EstimateImportRowUpdateProcessor;
use Cortex\Module\Estimate\Api\State\EstimateImportProcessor;
use Cortex\Module\Estimate\Api\State\EstimateImportDeleteProcessor;
use Cortex\Module\Estimate\Api\State\EstimateImportProvider;

#[ApiResource(operations: [
    new Post(
        uriTemplate: '/estimate-imports',
        status: 202,
        security: "is_granted('estimate.import')",
        input: CreateEstimateImportRequest::class,
        name: 'Estimate.ImportCreate',
        processor: EstimateImportProcessor::class
    ),
    new Post(
        uriTemplate: '/estimate-imports/{importId}/rows/{rowId}',
        uriVariables: ['importId', 'rowId'],
        requirements: ['importId' => '[0-9a-fA-F-]{36}', 'rowId' => '[0-9]+'],
        security: "is_granted('estimate.import')",
        input: UpdateEstimateImportRowRequest::class,
        read: false,
        name: 'Estimate.ImportRowUpdate',
        processor: EstimateImportRowUpdateProcessor::class
    ),
    new Post(
        uriTemplate: '/estimate-imports/{id}/refresh-preview',
        requirements: ['id' => '[0-9a-fA-F-]{36}'],
        security: "is_granted('estimate.import')",
        input: false,
        read: false,
        name: 'Estimate.ImportRefreshPreview',
        processor: EstimateImportProcessor::class
    ),
    new Delete(
        uriTemplate: '/estimate-imports/{id}',
        requirements: ['id' => '[0-9a-fA-F-]{36}'],
        security: "is_granted('estimate.import')",
        read: false,
        name: 'Estimate.ImportDelete',
        processor: EstimateImportDeleteProcessor::class
    ),
    new Get(
        uriTemplate: '/estimate-imports/{id}',
        requirements: ['id' => '[0-9a-fA-F-]{36}'],
        security: "is_granted('estimate.view')",
        name: 'Estimate.ImportDetail',
        provider: EstimateImportProvider::class
    ),
    new Post(
        uriTemplate: '/estimate-imports/{id}/confirm',
        requirements: ['id' => '[0-9a-fA-F-]{36}'],
        security: "is_granted('estimate.import')",
        input: false,
        read: false,
        name: 'Estimate.ImportConfirm',
        processor: EstimateImportProcessor::class
    ),
])]
final readonly class EstimateImportResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $state,
        public string $fileId,
        public ?string $estimateId,
        public ?string $contractId,
        public string $taskId,
        public int $rowsCount,
        public int $errorsCount,
        public int $warningsCount,
    ) {
    }
}
