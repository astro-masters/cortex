<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use Cortex\Module\Estimate\Api\State\ContractEstimateProvider;

#[ApiResource(shortName: 'ContractEstimate', operations: [
    new Get(
        uriTemplate: '/contracts/{contractId}/estimate',
        uriVariables: ['contractId'],
        security: "is_granted('estimate.view')",
        provider: ContractEstimateProvider::class,
    ),
])]
final readonly class ContractEstimateResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $contractId,
        public string $name,
        public string $currentVersionId,
        public int $currentVersionNumber,
        public string $currentVersionCreatedAt,
    ) {
    }
}
