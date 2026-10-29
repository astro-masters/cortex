<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Inventory\Api\Dto\UpdPreviewRequest;
use Cortex\Module\Inventory\Api\Dto\UpdConfirmRequest;
use Cortex\Module\Inventory\Api\State\UpdImportProcessor;

#[ApiResource(operations: [
    new Post(uriTemplate: '/inventory-receipt-imports/preview', security: "is_granted('inventory.create')", input: UpdPreviewRequest::class, read: false, processor: UpdImportProcessor::class),
    new Post(uriTemplate: '/inventory-receipt-imports/confirm', security: "is_granted('inventory.create')", input: UpdConfirmRequest::class, output: InventoryDocumentResource::class, read: false, processor: UpdImportProcessor::class),
])]
final readonly class UpdPreviewResource
{
    /**
     * @param array<string, mixed> $seller
     * @param array<string, mixed> $buyer
     * @param list<array<string, mixed>> $lines
     * @param list<string> $warnings
     */
    public function __construct(public string $fileHash, public string $externalId, public string $number, public string $date, public array $seller, public array $buyer, public array $lines, public array $warnings, public ?string $importedDocumentNumber = null) {}
}
