<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Estimate\Api\State\EstimateImportIssueProvider;

#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/estimate-imports/{importId}/issues',
        uriVariables: ['importId'],
        requirements: ['importId' => '[0-9a-fA-F-]{36}'],
        paginationEnabled: false,
        security: "is_granted('estimate.view')",
        name: 'Estimate.ImportIssues',
        provider: EstimateImportIssueProvider::class,
    ),
])]
final readonly class EstimateImportIssueResource
{
    /** @param array<string, scalar|null> $parameters */
    public function __construct(
        #[ApiProperty(identifier: true)] public int $id,
        public ?int $excelRow,
        public ?string $columnName,
        public string $severity,
        public string $code,
        public array $parameters,
    ) {
    }
}
