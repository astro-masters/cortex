<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Api\Dto\InventoryReversalRequest;
use Cortex\Module\Inventory\Api\State\InventoryDocumentActionProcessor;
use Cortex\Module\Inventory\Api\State\InventoryDocumentProcessor;
use Cortex\Module\Inventory\Api\State\InventoryDocumentProvider;

#[ApiResource(shortName: 'InventoryDocument', operations: [
    new GetCollection(
        uriTemplate: '/inventory-documents', paginationItemsPerPage: 30, paginationMaximumItemsPerPage: 100, paginationClientItemsPerPage: true,
        security: "is_granted('inventory.view')", provider: InventoryDocumentProvider::class,
        parameters: [
            'number' => new QueryParameter(description: 'Поиск по номеру документа'),
            'status' => new QueryParameter(description: 'Статус документа'),
            'type' => new QueryParameter(description: 'Тип документа'),
            'warehouseId' => new QueryParameter(description: 'Идентификатор склада'),
            'sort' => new QueryParameter(description: 'Сортировка: createdAt'),
        ]
    ),
    new Get(
        uriTemplate: '/inventory-documents/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')",
        provider: InventoryDocumentProvider::class
    ),
    new Post(
        uriTemplate: '/inventory-documents',
        status: 201,
        security: "is_granted('inventory.create')",
        input: InventoryDocumentRequest::class,
        processor: InventoryDocumentProcessor::class
    ),
    new Put(
        uriTemplate: '/inventory-documents/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.update')",
        input: InventoryDocumentRequest::class,
        read: false,
        processor: InventoryDocumentProcessor::class
    ),
    new Delete(
        uriTemplate: '/inventory-documents/{id}',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        status: 204,
        security: "is_granted('inventory.delete')",
        read: false,
        output: false,
        processor: InventoryDocumentProcessor::class
    ),
    new Post(
        uriTemplate: '/inventory-documents/{id}/post',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.post')",
        input: false,
        processor: InventoryDocumentActionProcessor::class
    ),
    new Post(
        uriTemplate: '/inventory-documents/{id}/reverse',
        requirements: ['id' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.reverse')",
        input: InventoryReversalRequest::class,
        processor: InventoryDocumentActionProcessor::class
    ),
])]
final readonly class InventoryDocumentResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $warehouseId,
        public string $warehouseTitle,
        public string $type,
        public string $status,
        public string $number,
        public string $documentDate,
        public ?string $sourceFileId,
        public ?string $reversesDocumentId,
        public ?string $reversalReason,
        public ?string $requestKey,
        public ?string $postedAt,
        public ?string $postedById,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
        public ?string $reversalDocumentId = null,
        public ?string $reversalDocumentNumber = null,
        public ?string $estimateVersionId = null,
        public ?string $sourceExternalId = null,
        public ?string $sourceHash = null,
        public ?string $sourceFileName = null,
    ) {
    }
}
