<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Inventory\Api\Dto\UpdDraftCreateRequest;
use Cortex\Module\Inventory\Api\Dto\UpdDraftUpdateRequest;
use Cortex\Module\Inventory\Api\State\UpdDraftProcessor;
use Cortex\Module\Inventory\Api\State\UpdDraftProvider;

#[ApiResource(operations: [
    new Post(uriTemplate: '/inventory-upd-drafts', security: "is_granted('inventory.create')", input: UpdDraftCreateRequest::class, read: false, processor: UpdDraftProcessor::class),
    new Get(uriTemplate: '/inventory-upd-drafts/{id}', requirements: ['id' => '[0-9a-fA-F-]{36}'], security: "is_granted('inventory.view')", provider: UpdDraftProvider::class),
    new Put(uriTemplate: '/inventory-upd-drafts/{id}', requirements: ['id' => '[0-9a-fA-F-]{36}'], security: "is_granted('inventory.update')", input: UpdDraftUpdateRequest::class, read: false, processor: UpdDraftProcessor::class),
    new Post(uriTemplate: '/inventory-upd-drafts/{id}/post', requirements: ['id' => '[0-9a-fA-F-]{36}'], security: "is_granted('inventory.post')", input: false, read: false, processor: UpdDraftProcessor::class),
])]
final readonly class UpdDraftResource
{
    /**
     * @param array<string, mixed> $preview
     * @param array<string, array<string, ?string>> $assignments
     * @param list<string> $documentIds
     */
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $fileId,
        public string $fileHash,
        public array $preview,
        public array $assignments,
        public array $documentIds,
    ) {
    }
}
