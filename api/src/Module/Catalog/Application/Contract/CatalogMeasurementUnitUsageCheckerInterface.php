<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Contract;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('catalog.measurement_unit_usage_checker')]
interface CatalogMeasurementUnitUsageCheckerInterface
{
    public function isUsed(MeasurementUnit $entity): bool;
}
