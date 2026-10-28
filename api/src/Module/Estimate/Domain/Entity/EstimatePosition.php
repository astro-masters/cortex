<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Entity;

use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Shared\Domain\Money\MoneyMath;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'estimate_position')]
#[ORM\UniqueConstraint(name: 'uniq_estimate_position_code', columns: ['version_id', 'external_code'])]
class EstimatePosition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EstimateVersion::class)]
    #[ORM\JoinColumn(name: 'version_id', nullable: false, onDelete: 'CASCADE')]
    private EstimateVersion $version;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'CASCADE')]
    private ?self $parent;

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
    private ?string $accountMethod;

    #[ORM\Column(name: 'is_nominal_material', options: ['default' => false])]
    private bool $isNominalMaterial;

    #[ORM\Column(name: 'metric_rate', type: 'decimal', precision: 18, scale: 6, nullable: true)]
    private ?string $metricRate;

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

    public function __construct(EstimateVersion $version, ?self $parent, EstimateImportRow $row)
    {
        $this->version = $version;
        $this->parent = $parent;
        $this->sortOrder = $row->getSortOrder();
        $this->type = $row->getType();
        $this->externalCode = $row->getExternalCode();
        $this->name = $row->getName();
        $this->unit = $row->getUnit();
        $this->accountMethod = $row->getAccountMethod();
        $this->isNominalMaterial = $row->isNominalMaterial();
        $this->metricRate = $row->getMetricRate();
        $this->quantity = $row->getQuantity();
        $this->materialUnitPrice = $row->getMaterialUnitPrice();
        $this->workUnitPrice = $row->getWorkUnitPrice();
        $this->materialTotal = $row->getMaterialTotal();
        $this->workTotal = $row->getWorkTotal();
        $this->total = $row->getTotal();
        $this->note = $row->getNote();
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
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

    public function getExecutionUnitPrice(): ?string
    {
        return $this->type === EstimateImportRowType::Work ? $this->materialUnitPrice : null;
    }

    public function getAuxiliaryMaterialsUnitPrice(): ?string
    {
        return $this->type === EstimateImportRowType::Work ? $this->workUnitPrice : null;
    }

    public function getId(): int
    {
        if ($this->id === null) {
            throw new \LogicException('Идентификатор позиции сметы доступен только после сохранения.');
        }

        return $this->id;
    }

    public function getVersion(): EstimateVersion
    {
        return $this->version;
    }

    public function getParent(): ?EstimatePosition
    {
        return $this->parent;
    }

    public function update(string $name, ?string $unit, ?string $quantity, ?string $materialUnitPrice, ?string $workUnitPrice, ?string $note): void
    {
        $amountsUnchanged = self::sameDecimal($this->quantity, $quantity, 4)
            && self::sameDecimal($this->materialUnitPrice, $materialUnitPrice, 2)
            && self::sameDecimal($this->workUnitPrice, $workUnitPrice, 2);
        $this->name = $name;
        $this->unit = $unit;
        $this->quantity = $quantity;
        $this->materialUnitPrice = $materialUnitPrice;
        $this->workUnitPrice = $workUnitPrice;
        $this->note = $note;

        if ($amountsUnchanged) {
            return;
        }
        if ($quantity === null) {
            $this->materialTotal = null;
            $this->workTotal = null;
            $this->total = null;

            return;
        }

        $this->materialTotal = $materialUnitPrice === null ? null : self::calculateTotal(self::numeric($quantity), self::numeric($materialUnitPrice));
        $this->workTotal = $workUnitPrice === null ? null : self::calculateTotal(self::numeric($quantity), self::numeric($workUnitPrice));
        $materialTotal = $this->materialTotal ?? '0';
        $workTotal = $this->workTotal ?? '0';
        $this->total = MoneyMath::add(self::numeric($materialTotal), self::numeric($workTotal));
    }

    public function updateGroupTotals(string $materialTotal, string $workTotal): void
    {
        $this->materialTotal = $materialTotal;
        $this->workTotal = $workTotal;
        $this->total = MoneyMath::add(self::numeric($materialTotal), self::numeric($workTotal));
    }

    private static function sameDecimal(?string $left, ?string $right, int $scale): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }
        return bccomp(self::numeric($left), self::numeric($right), $scale) === 0;
    }

    private static function calculateTotal(string $quantity, string $price): string
    {
        return MoneyMath::multiply(self::numeric($quantity), self::numeric($price));
    }

    /** @return numeric-string */
    private static function numeric(string $value): string
    {
        if (!is_numeric($value) || preg_match('/^-?\d+(?:\.\d+)?$/D', $value) !== 1) {
            throw new \InvalidArgumentException('Значение сметы должно быть десятичным числом.');
        }

        return $value;
    }
}
