<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseProductRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WarehouseProductRepository::class)]
#[ORM\Table(name: 'inventory_warehouse_product')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_warehouse_product', columns: ['warehouse_id', 'product_id'])]
class WarehouseProduct
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    #[ORM\JoinColumn(name: 'warehouse_id', nullable: false, onDelete: 'RESTRICT')]
    private Warehouse $warehouse;
    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT')]
    private Product $product;

    public function __construct(Warehouse $warehouse, Product $product)
    {
        $this->warehouse = $warehouse;
        $this->product = $product;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getWarehouse(): Warehouse
    {
        return $this->warehouse;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }
}
