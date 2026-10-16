<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\Identity\Domain\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_stock_movement')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_stock_movement_line', columns: ['document_line_id'])]
class StockMovement
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\OneToOne(targetEntity: InventoryDocumentLine::class)]
    #[ORM\JoinColumn(name: 'document_line_id', nullable: false, onDelete: 'RESTRICT')]
    private InventoryDocumentLine $documentLine;
    #[ORM\ManyToOne(targetEntity: WarehouseProduct::class)]
    #[ORM\JoinColumn(name: 'warehouse_product_id', nullable: false, onDelete: 'RESTRICT')]
    private WarehouseProduct $warehouseProduct;
    #[ORM\Column(name: 'quantity_delta', type: 'decimal', precision: 18, scale: 4)]
    private string $quantityDelta;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'actor_id', nullable: false, onDelete: 'RESTRICT')]
    private User $actor;

    public function __construct(InventoryDocumentLine $documentLine, WarehouseProduct $warehouseProduct, string $quantityDelta, User $actor)
    {
        $this->documentLine = $documentLine;
        $this->warehouseProduct = $warehouseProduct;
        $this->quantityDelta = $quantityDelta;
        $this->actor = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getDocumentLine(): InventoryDocumentLine
    {
        return $this->documentLine;
    }

    public function getWarehouseProduct(): WarehouseProduct
    {
        return $this->warehouseProduct;
    }

    public function getQuantityDelta(): string
    {
        return $this->quantityDelta;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getActor(): User
    {
        return $this->actor;
    }


}
