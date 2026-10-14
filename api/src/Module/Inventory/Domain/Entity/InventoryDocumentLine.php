<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_document_line')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_document_line_number', columns: ['document_id', 'line_number'])]
class InventoryDocumentLine
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\ManyToOne(targetEntity: InventoryDocument::class)]
    #[ORM\JoinColumn(name: 'document_id', nullable: false, onDelete: 'CASCADE')]
    private InventoryDocument $document;
    #[ORM\Column(name: 'line_number')]
    private int $lineNumber;
    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT')]
    private Product $product;
    #[ORM\Column(type: 'decimal', precision: 18, scale: 4)]
    private string $quantity;
    #[ORM\ManyToOne(targetEntity: MeasurementUnit::class)]
    #[ORM\JoinColumn(name: 'metric_id', nullable: false, onDelete: 'RESTRICT')]
    private MeasurementUnit $metric;

    public function __construct(InventoryDocument $document, int $lineNumber, Product $product, string $quantity, MeasurementUnit $metric)
    {
        $this->document = $document;
        $this->lineNumber = $lineNumber;
        $this->product = $product;
        $this->quantity = $quantity;
        $this->metric = $metric;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getDocument(): InventoryDocument
    {
        return $this->document;
    }

    public function getLineNumber(): int
    {
        return $this->lineNumber;
    }

    public function setLineNumber(int $lineNumber): void
    {
        $this->lineNumber = $lineNumber;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getMetric(): MeasurementUnit
    {
        return $this->metric;
    }

    public function update(Product $product, string $quantity, MeasurementUnit $metric): void
    {
        $this->product = $product;
        $this->quantity = $quantity;
        $this->metric = $metric;
    }
}
