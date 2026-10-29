<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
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
    #[ORM\JoinColumn(name: 'product_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Product $product;
    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $title = null;
    #[ORM\Column(name: 'source_line_number', length: 100, nullable: true)]
    private ?string $sourceLineNumber = null;
    #[ORM\Column(name: 'source_title', length: 1000, nullable: true)]
    private ?string $sourceTitle = null;
    #[ORM\Column(name: 'source_unit', length: 255, nullable: true)]
    private ?string $sourceUnit = null;
    #[ORM\Column(name: 'source_quantity', type: 'decimal', precision: 18, scale: 4, nullable: true)]
    private ?string $sourceQuantity = null;
    #[ORM\Column(name: 'source_price', type: 'decimal', precision: 22, scale: 6, nullable: true)]
    private ?string $sourcePrice = null;
    #[ORM\Column(name: 'source_vat', length: 100, nullable: true)]
    private ?string $sourceVat = null;
    #[ORM\ManyToOne(targetEntity: EstimatePosition::class)]
    #[ORM\JoinColumn(name: 'estimate_position_id', nullable: true, onDelete: 'RESTRICT')]
    private ?EstimatePosition $estimatePosition = null;
    #[ORM\ManyToOne(targetEntity: WarehouseZone::class)]
    #[ORM\JoinColumn(name: 'zone_id', nullable: true, onDelete: 'RESTRICT')]
    private ?WarehouseZone $zone = null;
    #[ORM\Column(type: 'decimal', precision: 18, scale: 4)]
    private string $quantity;
    #[ORM\ManyToOne(targetEntity: MeasurementUnit::class)]
    #[ORM\JoinColumn(name: 'metric_id', nullable: false, onDelete: 'RESTRICT')]
    private MeasurementUnit $metric;

    public function __construct(InventoryDocument $document, int $lineNumber, ?Product $product, string $quantity, MeasurementUnit $metric, ?string $title = null)
    {
        $this->document = $document;
        $this->lineNumber = $lineNumber;
        $this->product = $product;
        $this->quantity = $quantity;
        $this->metric = $metric;
        $this->title = $title;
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
        return $this->product ?? throw new \DomainException('Товар строки прихода не определён.');
    }

    public function getOptionalProduct(): ?Product
    {
        return $this->product;
    }

    public function assignProduct(Product $product): void
    {
        $this->product = $product;
    }

    public function getTitle(): string
    {
        return $this->title ?? $this->getProduct()->getTitle();
    }

    public function getEstimatePosition(): ?EstimatePosition
    {
        return $this->estimatePosition;
    }

    public function setEstimatePosition(?EstimatePosition $position): void
    {
        $this->estimatePosition = $position;
    }

    public function getZone(): ?WarehouseZone
    {
        return $this->zone;
    }

    public function setZone(?WarehouseZone $zone): void
    {
        $this->zone = $zone;
    }

    public function setSourceData(string $number, string $title, string $unit, string $quantity, ?string $price, ?string $vat): void
    {
        $this->sourceLineNumber = $number;
        $this->sourceTitle = $title;
        $this->sourceUnit = $unit;
        $this->sourceQuantity = $quantity;
        $this->sourcePrice = $price;
        $this->sourceVat = $vat;
    }

    /** @return array{sourceLineNumber: ?string, sourceTitle: ?string, sourceUnit: ?string, sourceQuantity: ?string, sourcePrice: ?string, sourceVat: ?string} */
    public function getSourceData(): array
    {
        return ['sourceLineNumber' => $this->sourceLineNumber, 'sourceTitle' => $this->sourceTitle, 'sourceUnit' => $this->sourceUnit, 'sourceQuantity' => $this->sourceQuantity, 'sourcePrice' => $this->sourcePrice, 'sourceVat' => $this->sourceVat];
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getMetric(): MeasurementUnit
    {
        return $this->metric;
    }

    public function update(?Product $product, string $quantity, MeasurementUnit $metric, ?string $title = null): void
    {
        $this->product = $product;
        $this->quantity = $quantity;
        $this->metric = $metric;
        $this->title = $title;
    }
}
