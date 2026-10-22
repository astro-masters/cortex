<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use Cortex\Module\Catalog\Api\Resource\MeasurementUnitAliasResource;
use Cortex\Module\Catalog\Api\Resource\MeasurementUnitResource;
use Cortex\Module\Catalog\Api\Resource\ProductResource;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Cortex\Module\Catalog\Domain\Entity\Product;

readonly class CatalogResourceFactory
{
    public function unit(MeasurementUnit $unit): MeasurementUnitResource
    {
        return new MeasurementUnitResource(
            (string)$unit->getId(),
            $unit->getCode(),
            $unit->getTitle(),
            $unit->getCreatedAt()->format(DATE_ATOM),
            $unit->getUpdatedAt()->format(DATE_ATOM),
            $unit->getUserCreated()->getId()->toRfc4122(),
            $unit->getUserUpdated()->getId()->toRfc4122()
        );
    }

    public function product(Product $product, ?string $quantity = null): ProductResource
    {
        return new ProductResource(
            (string)$product->getId(),
            $product->getTitle(),
            (string)$product->getMetric()->getId(),
            $product->getMetric()->getTitle(),
            $product->getMetricRate(),
            $product->getCreatedAt()->format(DATE_ATOM),
            $product->getUpdatedAt()->format(DATE_ATOM),
            $product->getUserCreated()->getId()->toRfc4122(),
            $product->getUserUpdated()->getId()->toRfc4122(),
            $quantity,
        );
    }

    public function alias(MeasurementUnitAlias $alias): MeasurementUnitAliasResource
    {
        return new MeasurementUnitAliasResource((string)$alias->getId(), (string)$alias->getUnit()->getId(), $alias->getNormalizedAlias());
    }
}
