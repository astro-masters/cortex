<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Project\Api\Dto\AttachContractDocumentRequest;
use Cortex\Module\Project\Api\State\ContractDocumentProcessor;
use Cortex\Module\Project\Api\State\ContractDocumentProvider;

#[ApiResource(shortName: 'ContractDocument', operations: [
    new GetCollection(
        uriTemplate: '/contracts/{contractId}/documents',
        uriVariables: ['contractId'],
        paginationEnabled: false,
        security: "is_granted('project.view')",
        provider: ContractDocumentProvider::class,
    ),
    new Post(
        uriTemplate: '/contracts/{contractId}/documents',
        uriVariables: ['contractId'],
        status: 201,
        security: "is_granted('project.update')",
        input: AttachContractDocumentRequest::class,
        processor: ContractDocumentProcessor::class,
    ),
    new Delete(
        uriTemplate: '/contracts/{contractId}/documents/{id}',
        uriVariables: ['contractId', 'id'],
        status: 204,
        security: "is_granted('project.update')",
        read: false,
        output: false,
        processor: ContractDocumentProcessor::class,
    ),
])]
final readonly class ContractDocumentResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $contractId,
        public string $fileId,
        public string $fileName,
        public string $mediaType,
        public string $createdAt,
        public string $attachedById,
        public string $attachedByName,
        public string $category,
        public int $size,
    ) {
    }
}
