<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Inventory\Api\Resource\InventoryDocumentResource;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;

readonly class InventoryDocumentResourceFactory
{
    public function create(InventoryDocument $document, ?InventoryDocument $reversalDocument = null): InventoryDocumentResource
    {
        return new InventoryDocumentResource(
            (string)$document->getId(),
            (string)$document->getWarehouse()->getId(),
            $document->getWarehouse()->getTitle(),
            $document->getType()->value,
            $document->getStatus()->value,
            $document->getNumber(),
            $document->getDocumentDate()->format('Y-m-d'),
            $document->getSourceFile()?->getId()->toRfc4122(),
            $document->getReversesDocument() === null ? null : (string)$document->getReversesDocument()->getId(),
            $document->getReversalReason(),
            $document->getRequestKey(),
            $document->getPostedAt()?->format(DATE_ATOM),
            $document->getPostedBy()?->getId()->toRfc4122(),
            $document->getCreatedAt()->format(DATE_ATOM),
            $document->getUpdatedAt()->format(DATE_ATOM),
            $document->getUserCreated()->getId()->toRfc4122(),
            $document->getUserUpdated()->getId()->toRfc4122(),
            $reversalDocument === null ? null : (string)$reversalDocument->getId(),
            $reversalDocument?->getNumber(),
            $document->getEstimateVersion()?->getId()->toRfc4122(),
            $document->getSourceExternalId(),
            $document->getSourceHash(),
            $document->getSourceFile()?->getOriginalName(),
        );
    }
}
