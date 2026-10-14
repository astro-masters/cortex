<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Dto;

use Cortex\Module\Catalog\Domain\Enum\CatalogMatchStatus;

final readonly class CatalogProductResolution
{
    public function __construct(
        public CatalogMatchStatus $status,
        public ?string $unitId,
        public ?string $productId,
        public ?string $catalogMetricRate,
        public ?string $reason,
    ) {
    }
}
