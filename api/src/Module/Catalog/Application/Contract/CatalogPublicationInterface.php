<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Contract;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Identity\Domain\Entity\User;

interface CatalogPublicationInterface
{
    public function resolveMeasurementUnit(?string $title): ?MeasurementUnit;

    public function identityKey(string $title): string;

    public function findOrCreateProduct(
        string $title,
        ?string $unitTitle,
        ?string $expectedProductId,
        ?string $expectedMetricId,
        ?string $expectedMetricRate,
        string $targetMetricRate,
        User $actor,
    ): Product;
}
