<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductUsageCheckerInterface;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimatePositionProductRepository;

readonly class EstimatePositionProductUsageChecker implements CatalogProductUsageCheckerInterface
{
    public function __construct(private EstimatePositionProductRepository $positions)
    {
    }

    public function isUsed(Product $entity): bool
    {
        return $this->positions->usesProduct($entity);
    }
}
