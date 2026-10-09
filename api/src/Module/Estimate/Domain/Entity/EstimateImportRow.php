<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EstimateImportRowRepository::class)]
#[ORM\Table(name: 'estimate_import_row')]
#[ORM\UniqueConstraint(name: 'uniq_estimate_import_excel_row', columns: ['import_id', 'excel_row'])]
class EstimateImportRow
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EstimateImport::class)]
    #[ORM\JoinColumn(name: 'import_id', nullable: false, onDelete: 'CASCADE')]
    private EstimateImport $import;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'parent_row_id', nullable: true, onDelete: 'CASCADE')]
    private ?self $parent;

    #[ORM\Column(name: 'excel_row')]
    private int $excelRow;

    #[ORM\Column(name: 'sort_order')]
    private int $sortOrder;

    #[ORM\Column(enumType: EstimateImportRowType::class)]
    private EstimateImportRowType $type;

    #[ORM\Column(name: 'external_code', length: 100)]
    private string $externalCode;

    #[ORM\Column(length: 2000)]
    private string $name;

    #[ORM\Column(name: 'unit_name', length: 100, nullable: true)]
    private ?string $unit;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 4, nullable: true)]
    private ?string $quantity;

    #[ORM\Column(name: 'material_unit_price', type: 'decimal', precision: 18, scale: 2, nullable: true)]
    private ?string $materialUnitPrice;

    #[ORM\Column(name: 'work_unit_price', type: 'decimal', precision: 18, scale: 2, nullable: true)]
    private ?string $workUnitPrice;

    #[ORM\Column(name: 'material_total', type: 'decimal', precision: 18, scale: 2, nullable: true)]
    private ?string $materialTotal;

    #[ORM\Column(name: 'work_total', type: 'decimal', precision: 18, scale: 2, nullable: true)]
    private ?string $workTotal;

    #[ORM\Column(name: 'total', type: 'decimal', precision: 18, scale: 2, nullable: true)]
    private ?string $total;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note;

    public function __construct(
        EstimateImport $import,
        ?self $parent,
        int $excelRow,
        int $sortOrder,
        EstimateImportRowType $type,
        string $externalCode,
        string $name,
        ?string $unit,
        ?string $quantity,
        ?string $materialUnitPrice,
        ?string $workUnitPrice,
        ?string $materialTotal,
        ?string $workTotal,
        ?string $total,
        ?string $note
    ) {
        $this->import = $import;
        $this->parent = $parent;
        $this->excelRow = $excelRow;
        $this->sortOrder = $sortOrder;
        $this->type = $type;
        $this->externalCode = $externalCode;
        $this->name = $name;
        $this->unit = $unit;
        $this->quantity = $quantity;
        $this->materialUnitPrice = $materialUnitPrice;
        $this->workUnitPrice = $workUnitPrice;
        $this->materialTotal = $materialTotal;
        $this->workTotal = $workTotal;
        $this->total = $total;
        $this->note = $note;
    }

    public function getId(): int
    {
        if ($this->id === null) {
            throw new \LogicException('Идентификатор строки сметы доступен только после сохранения.');
        }

        return $this->id;
    }

    public function getType(): EstimateImportRowType
    {
        return $this->type;
    }

    public function getExternalCode(): string
    {
        return $this->externalCode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function getExcelRow(): int
    {
        return $this->excelRow;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function getQuantity(): ?string
    {
        return $this->quantity;
    }

    public function getMaterialUnitPrice(): ?string
    {
        return $this->materialUnitPrice;
    }

    public function getWorkUnitPrice(): ?string
    {
        return $this->workUnitPrice;
    }

    public function getMaterialTotal(): ?string
    {
        return $this->materialTotal;
    }

    public function getWorkTotal(): ?string
    {
        return $this->workTotal;
    }

    public function getTotal(): ?string
    {
        return $this->total;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setCalculatedTotals(string $materialTotal, string $workTotal, string $total): void
    {
        $this->materialTotal = $materialTotal;
        $this->workTotal = $workTotal;
        $this->total = $total;
    }

    public function getImport(): EstimateImport
    {
        return $this->import;
    }

    public function setImport(EstimateImport $import): EstimateImportRow
    {
        $this->import = $import;

        return $this;
    }

}
