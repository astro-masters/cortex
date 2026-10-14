<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Inventory\Api\Resource\InventoryDocumentLineResource;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;

final readonly class InventoryDocumentLineResourceFactory
{
    public function create(InventoryDocumentLine $line): InventoryDocumentLineResource
    {
        return new InventoryDocumentLineResource(
            (string)$line->getId(),
            (string)$line->getDocument()->getId(),
            $line->getLineNumber(),
            (string)$line->getProduct()->getId(),
            $line->getProduct()->getTitle(),
            $line->getQuantity(),
            (string)$line->getMetric()->getId(),
            $line->getMetric()->getTitle(),
        );
    }
}
