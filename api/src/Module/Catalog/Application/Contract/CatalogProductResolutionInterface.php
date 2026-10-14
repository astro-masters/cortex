<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Contract;

use Cortex\Module\Catalog\Application\Dto\CatalogProductResolution;
use Cortex\Module\Identity\Domain\Entity\User;

interface CatalogProductResolutionInterface
{
    public function resolve(string $title, ?string $unitTitle, ?string $sourceMetricRate): CatalogProductResolution;

    public function resolveMetricId(?string $unitTitle): ?string;

    public function updateMetricRate(string $productId, string $metricId, string $expectedRate, string $targetRate, User $actor): bool;
}
