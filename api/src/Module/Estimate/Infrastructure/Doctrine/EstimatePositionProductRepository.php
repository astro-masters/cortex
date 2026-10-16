<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionProduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EstimatePositionProduct> */
class EstimatePositionProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EstimatePositionProduct::class);
    }

    public function usesProduct(Product $product): bool
    {
        return $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT 1 FROM estimate_position_product WHERE product_id = :id LIMIT 1',
            ['id' => $product->getId()],
        ) !== false;
    }
}
