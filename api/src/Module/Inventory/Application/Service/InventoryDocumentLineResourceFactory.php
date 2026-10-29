<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Inventory\Api\Resource\InventoryDocumentLineResource;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;

readonly class InventoryDocumentLineResourceFactory
{
    public function create(InventoryDocumentLine $line): InventoryDocumentLineResource
    {
        $source = $line->getSourceData();
        return new InventoryDocumentLineResource(
            (string)$line->getId(),
            (string)$line->getDocument()->getId(),
            $line->getLineNumber(),
            $line->getOptionalProduct()?->getId(),
            $line->getTitle(),
            $line->getQuantity(),
            (string)$line->getMetric()->getId(),
            $line->getMetric()->getTitle(),
            $line->getTitle(),
            $line->getEstimatePosition() === null ? null : (string) $line->getEstimatePosition()->getId(),
            $line->getEstimatePosition()?->getExternalCode(),
            $line->getEstimatePosition()?->getName(),
            $source['sourceLineNumber'],
            $source['sourceTitle'],
            $source['sourceUnit'],
            $source['sourceQuantity'],
            $source['sourcePrice'],
            $source['sourceVat'],
            $line->getZone()?->getId(),
            $line->getZone()?->getCode(),
            $line->getZone()?->getTitle(),
        );
    }
}
