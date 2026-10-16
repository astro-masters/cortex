<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Contract;

use Cortex\Module\Catalog\Application\Dto\CatalogProductResolution;
use Cortex\Module\Identity\Domain\Entity\User;

interface CatalogProductResolutionInterface
{
    public function resolve(string $title, ?string $unitTitle, ?string $sourceMetricRate, ?User $actor = null): CatalogProductResolution;

    public function resolveMetricId(?string $unitTitle, ?User $actor = null): ?string;

    public function updateMetricRate(string $productId, string $metricId, string $expectedRate, string $targetRate, User $actor): bool;
}
