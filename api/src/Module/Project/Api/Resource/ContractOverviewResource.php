<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use Cortex\Module\Project\Api\State\ContractOverviewProvider;

#[ApiResource(operations: [
    new Get(uriTemplate: '/contracts/{id}/overview', security: "is_granted('project.view')", provider: ContractOverviewProvider::class),
])]
final readonly class ContractOverviewResource
{
    /** @param list<ContractDocumentResource> $recentDocuments */
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public ?string $estimateVersionId,
        public ?int $estimateVersionNumber,
        public int $positionCount,
        public int $plannedWorkCount,
        public int $warehouseCount,
        public int $documentCount,
        #[ApiProperty(readableLink: true)] public array $recentDocuments,
    ) {
    }
}
