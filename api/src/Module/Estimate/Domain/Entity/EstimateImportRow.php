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

    #[ORM\Column(name: 'account_method', length: 100, nullable: true)]
    private ?string $accountMethod = null;

    #[ORM\Column(name: 'is_nominal_material', options: ['default' => false])]
    private bool $isNominalMaterial = false;

    #[ORM\Column(name: 'metric_rate', type: 'decimal', precision: 18, scale: 6, nullable: true)]
    private ?string $metricRate = null;

    #[ORM\Column(name: 'resolved_metric_id', type: 'bigint', nullable: true)]
    private ?string $resolvedMetricId = null;

    #[ORM\Column(name: 'catalog_product_id', type: 'bigint', nullable: true)]
    private ?string $catalogProductId = null;

    #[ORM\Column(name: 'catalog_product_status', length: 20, nullable: true)]
    private ?string $catalogProductStatus = null;

    #[ORM\Column(name: 'catalog_product_reason', length: 50, nullable: true)]
    private ?string $catalogProductReason = null;

    #[ORM\Column(name: 'catalog_metric_rate', type: 'decimal', precision: 18, scale: 6, nullable: true)]
    private ?string $catalogMetricRate = null;

    #[ORM\Column(name: 'catalog_rate_decision', length: 32, nullable: true)]
    private ?string $catalogRateDecision = null;

    #[ORM\Column(name: 'catalog_target_metric_rate', type: 'decimal', precision: 18, scale: 6, nullable: true)]
    private ?string $catalogTargetMetricRate = null;

    #[ORM\Column(name: 'catalog_expected_product_id', type: 'bigint', nullable: true)]
    private ?string $catalogExpectedProductId = null;

    #[ORM\Column(name: 'catalog_expected_metric_id', type: 'bigint', nullable: true)]
    private ?string $catalogExpectedMetricId = null;

    #[ORM\Column(name: 'catalog_expected_metric_rate', type: 'decimal', precision: 18, scale: 6, nullable: true)]
    private ?string $catalogExpectedMetricRate = null;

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
        ?string $note,
        ?string $accountMethod = null,
        bool $isNominalMaterial = false,
        ?string $metricRate = null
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
        $this->accountMethod = $type === EstimateImportRowType::Material ? $accountMethod : null;
        $this->isNominalMaterial = $type === EstimateImportRowType::Material && $isNominalMaterial;
        $this->metricRate = $type === EstimateImportRowType::Material ? $metricRate : null;
    }

    public function updatePreview(
        string $externalCode,
        string $name,
        ?string $unit,
        ?string $quantity,
        ?string $materialUnitPrice,
        ?string $workUnitPrice,
        ?string $note,
        ?string $accountMethod,
        bool $isNominalMaterial,
        ?string $metricRate,
        ?string $materialTotal,
        ?string $workTotal,
        ?string $total,
    ): void {
        $this->externalCode = $externalCode;
        $this->name = $name;
        $this->unit = $unit;
        $this->quantity = $quantity;
        $this->materialUnitPrice = $materialUnitPrice;
        $this->workUnitPrice = $workUnitPrice;
        $this->note = $note;
        $this->accountMethod = $this->type === EstimateImportRowType::Material ? $accountMethod : null;
        $this->isNominalMaterial = $this->type === EstimateImportRowType::Material && $isNominalMaterial;
        $this->metricRate = $this->type === EstimateImportRowType::Material ? $metricRate : null;
        $this->materialTotal = $materialTotal;
        $this->workTotal = $workTotal;
        $this->total = $total;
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

    public function setParent(?self $parent): void
    {
        $this->parent = $parent;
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

    public function getAccountMethod(): ?string
    {
        return $this->accountMethod;
    }

    public function isNominalMaterial(): bool
    {
        return $this->isNominalMaterial;
    }

    public function getMetricRate(): ?string
    {
        return $this->metricRate;
    }

    public function getResolvedMetricId(): ?string
    {
        return $this->resolvedMetricId;
    }

    public function setResolvedMetricId(?string $metricId): void
    {
        $this->resolvedMetricId = $metricId;
    }

    public function getCatalogProductId(): ?string
    {
        return $this->catalogProductId;
    }

    public function getCatalogProductStatus(): ?string
    {
        return $this->catalogProductStatus;
    }

    public function getCatalogProductReason(): ?string
    {
        return $this->catalogProductReason;
    }

    public function getCatalogMetricRate(): ?string
    {
        return $this->catalogMetricRate;
    }

    public function getCatalogRateDecision(): ?string
    {
        return $this->catalogRateDecision;
    }

    public function getCatalogTargetMetricRate(): ?string
    {
        return $this->catalogTargetMetricRate;
    }

    public function getCatalogExpectedProductId(): ?string
    {
        return $this->catalogExpectedProductId;
    }

    public function getCatalogExpectedMetricId(): ?string
    {
        return $this->catalogExpectedMetricId;
    }

    public function getCatalogExpectedMetricRate(): ?string
    {
        return $this->catalogExpectedMetricRate;
    }

    public function setCatalogResolution(string $status, ?string $metricId, ?string $productId, ?string $reason, ?string $catalogMetricRate): void
    {
        $this->catalogProductStatus = $status;
        $this->resolvedMetricId = $metricId;
        $this->catalogProductId = $productId;
        $this->catalogProductReason = $reason;
        $this->catalogMetricRate = $catalogMetricRate;
        $this->catalogTargetMetricRate = match ($status) {
            'matched' => $catalogMetricRate,
            'new' => $this->metricRate,
            default => null,
        };
    }

    public function recordCatalogRateDecision(string $decision, string $productId, string $metricId, string $expectedRate, string $targetRate): void
    {
        $this->catalogRateDecision = $decision;
        $this->catalogExpectedProductId = $productId;
        $this->catalogExpectedMetricId = $metricId;
        $this->catalogExpectedMetricRate = $expectedRate;
        $this->catalogTargetMetricRate = $targetRate;
        $this->catalogProductStatus = 'matched';
        $this->catalogProductReason = null;
    }

    public function clearCatalogRateDecision(): void
    {
        $this->catalogRateDecision = null;
        $this->catalogExpectedProductId = null;
        $this->catalogExpectedMetricId = null;
        $this->catalogExpectedMetricRate = null;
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

    public function getExecutionUnitPrice(): ?string
    {
        return $this->type === EstimateImportRowType::Work ? $this->materialUnitPrice : null;
    }

    public function getAuxiliaryMaterialsUnitPrice(): ?string
    {
        return $this->type === EstimateImportRowType::Work ? $this->workUnitPrice : null;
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
