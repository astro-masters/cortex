<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogMeasurementUnitUsageCheckerInterface;
use Cortex\Module\Catalog\Application\Contract\CatalogProductUsageCheckerInterface;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Doctrine\DBAL\Connection;

final readonly class InventoryCatalogUsageChecker implements CatalogMeasurementUnitUsageCheckerInterface, CatalogProductUsageCheckerInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function isUsed(MeasurementUnit|Product $entity): bool
    {
        if ($entity instanceof Product) {
            return (int)$this->connection->fetchOne('SELECT COUNT(*) FROM inventory_document_line WHERE product_id = :id', ['id' => $entity->getId()]) > 0;
        }

        return (int)$this->connection->fetchOne('SELECT COUNT(*) FROM inventory_document_line WHERE metric_id = :id', ['id' => $entity->getId()]) > 0;
    }
}
