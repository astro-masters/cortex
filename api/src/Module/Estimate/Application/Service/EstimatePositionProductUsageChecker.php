<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductUsageCheckerInterface;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EstimatePositionProductUsageChecker implements CatalogProductUsageCheckerInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function isUsed(Product $product): bool
    {
        return (int)$this->entityManager->getConnection()->fetchOne(
                'SELECT COUNT(*) FROM estimate_position_product WHERE product_id = :product',
                ['product' => $product->getId()],
            ) > 0;
    }
}
