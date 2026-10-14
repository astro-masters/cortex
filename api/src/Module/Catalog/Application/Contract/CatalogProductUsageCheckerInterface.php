<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Contract;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('catalog.product_usage_checker')]
interface CatalogProductUsageCheckerInterface
{
    public function isUsed(Product $product): bool;
}
