<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentLineRequest;
use Cortex\Module\Inventory\Api\State\InventoryDocumentLineProcessor;
use Cortex\Module\Inventory\Api\State\InventoryDocumentLineProvider;

#[ApiResource(shortName: 'InventoryDocumentLine', operations: [
    new GetCollection(uriTemplate: '/inventory-documents/{documentId}/lines', uriVariables: ['documentId'], requirements: ['documentId' => '[1-9][0-9]{0,18}'],
        security: "is_granted('inventory.view')", provider: InventoryDocumentLineProvider::class),
    new Post(
        uriTemplate: '/inventory-documents/{documentId}/lines',
        uriVariables: ['documentId'],
        requirements: ['documentId' => '[1-9][0-9]{0,18}'],
        status: 201,
        security: "is_granted('inventory.create')",
        input: InventoryDocumentLineRequest::class,
        read: false,
        processor: InventoryDocumentLineProcessor::class
    ),
    new Put(uriTemplate: '/inventory-documents/{documentId}/lines/{id}', uriVariables: ['documentId', 'id'], requirements: [
        'documentId' => '[1-9][0-9]{0,18}',
        'id' => '[1-9][0-9]{0,18}',
    ],
        security: "is_granted('inventory.update')", input: InventoryDocumentLineRequest::class, read: false, processor: InventoryDocumentLineProcessor::class),
    new Delete(
        uriTemplate: '/inventory-documents/{documentId}/lines/{id}',
        uriVariables: ['documentId', 'id'],
        requirements: ['documentId' => '[1-9][0-9]{0,18}', 'id' => '[1-9][0-9]{0,18}'],
        status: 204,
        security: "is_granted('inventory.delete')",
        read: false,
        output: false,
        processor: InventoryDocumentLineProcessor::class
    ),
])]
final readonly class InventoryDocumentLineResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $documentId,
        public int $lineNumber,
        public string $productId,
        public string $productTitle,
        public string $quantity,
        public string $metricId,
        public string $metricTitle,
    ) {
    }
}
