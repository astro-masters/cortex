<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Work\Api\State\WorkProvider;

#[ApiResource(shortName: 'Work', operations: [
    new GetCollection(uriTemplate: '/works', security: "is_granted('work.view')", provider: WorkProvider::class),
    new Get(uriTemplate: '/works/{id}', requirements: ['id' => '[1-9][0-9]{0,18}'], security: "is_granted('work.view')", provider: WorkProvider::class),
])]
final readonly class WorkResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $title,
        public string $metricId,
        public string $metricTitle,
        public string $plannedQuantity,
        public string $executionUnitPrice,
        public string $auxiliaryMaterialsUnitPrice,
        public string $status,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $estimatePositionId,
        public string $estimateVersionId,
        public int $estimateVersionNumber,
        public string $positionNumber,
        public ?string $note,
    ) {
    }
}
