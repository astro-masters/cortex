<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogMeasurementUnitUsageCheckerInterface;
use Cortex\Module\Catalog\Application\Contract\CatalogProductUsageCheckerInterface;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;

readonly class InventoryCatalogUsageChecker implements CatalogMeasurementUnitUsageCheckerInterface, CatalogProductUsageCheckerInterface
{
    public function __construct(private InventoryDocumentLineRepository $lines)
    {
    }

    public function isUsed(MeasurementUnit|Product $entity): bool
    {
        if ($entity instanceof Product) {
            return $this->lines->usesProduct($entity);
        }

        return $this->lines->usesMeasurementUnit($entity);
    }
}
