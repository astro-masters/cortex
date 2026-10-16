<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Doctrine;

use Cortex\Module\Inventory\Domain\Entity\StockBalance;
use Cortex\Module\Inventory\Domain\Entity\WarehouseProduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<StockBalance> */
final class StockBalanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StockBalance::class);
    }

    public function findForWarehouseProduct(WarehouseProduct $warehouseProduct): ?StockBalance
    {
        return $this->findOneBy(['warehouseProduct' => $warehouseProduct]);
    }
}
