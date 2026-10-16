<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Domain\Entity\WarehouseProduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<WarehouseProduct> */
final class WarehouseProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WarehouseProduct::class);
    }

    /** @return list<WarehouseProduct> */
    public function findByWarehouse(Warehouse $warehouse, int $page, int $size): array
    {
        return $this->createQueryBuilder('wp')->andWhere('wp.warehouse = :warehouse')->setParameter('warehouse', $warehouse)
            ->orderBy('wp.id', 'ASC')->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult();
    }

    public function countByWarehouse(Warehouse $warehouse): int
    {
        return (int)$this->createQueryBuilder('wp')->select('COUNT(wp.id)')->andWhere('wp.warehouse = :warehouse')->setParameter(
            'warehouse',
            $warehouse
        )->getQuery()->getSingleScalarResult();
    }

    public function findForPair(Warehouse $warehouse, Product $product): ?WarehouseProduct
    {
        return $this->findOneBy(['warehouse' => $warehouse, 'product' => $product]);
    }

    public function hasNonZeroBalance(Warehouse $warehouse): bool
    {
        return (int)$this->getEntityManager()->getConnection()->fetchOne(
                'SELECT COUNT(*) FROM inventory_stock_balance b JOIN inventory_warehouse_product wp ON wp.id = b.warehouse_product_id WHERE wp.warehouse_id = :warehouse AND b.quantity <> 0',
                ['warehouse' => $warehouse->getId()],
            ) > 0;
    }
}
