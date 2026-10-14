<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_stock_balance')]
class StockBalance
{
    #[ORM\Id, ORM\OneToOne(targetEntity: WarehouseProduct::class)]
    #[ORM\JoinColumn(name: 'warehouse_product_id', nullable: false, onDelete: 'RESTRICT')]
    private WarehouseProduct $warehouseProduct;
    #[ORM\Column(type: 'decimal', precision: 18, scale: 4)]
    private string $quantity;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(WarehouseProduct $warehouseProduct, string $quantity = '0.0000')
    {
        $this->warehouseProduct = $warehouseProduct;
        $this->quantity = $quantity;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getWarehouseProduct(): WarehouseProduct
    {
        return $this->warehouseProduct;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function changeBy(string $delta): void
    {
        if (!is_numeric($this->quantity) || !is_numeric($delta)) {
            throw new \DomainException('Количество остатка должно быть десятичным числом.');
        }
        $quantity = bcadd($this->quantity, $delta, 4);
        if (bccomp($quantity, '0', 4) < 0) {
            throw new \DomainException('Остаток не может быть отрицательным.');
        }
        $this->quantity = $quantity;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
