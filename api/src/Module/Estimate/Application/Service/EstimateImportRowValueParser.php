<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Shared\Domain\Money\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

readonly class EstimateImportRowValueParser
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** @return array{?string, ?string, ?string, ?string, ?string, ?string, int, int} */
    public function values(Worksheet $sheet, int $row, EstimateImportRowType $type, EstimateImport $import): array
    {
        if ($type === EstimateImportRowType::Group) {
            return [null, null, null, null, null, null, 0, 0];
        }
        $errors = 0;
        $warnings = 0;
        $quantity = $this->decimal($sheet, 'H'.$row);
        $materialUnitPrice = $this->decimal($sheet, 'I'.$row);
        $workUnitPrice = $type === EstimateImportRowType::Work ? $this->decimal($sheet, 'J'.$row) : '0.00';
        foreach (['H' => $quantity, 'I' => $materialUnitPrice, 'J' => $workUnitPrice] as $column => $value) {
            if ($value === null) {
                $this->issue($import, $row, $column, EstimateImportIssueSeverity::Error, 'estimate_import_decimal_required');
                ++$errors;
            }
        }
        if ($errors > 0 || $quantity === null || $materialUnitPrice === null || $workUnitPrice === null) {
            return [$quantity, $materialUnitPrice, $workUnitPrice, null, null, null, $errors, $warnings];
        }
        foreach (['H' => $quantity, 'I' => $materialUnitPrice, 'J' => $workUnitPrice] as $column => $value) {
            if ($value === null) {
                continue;
            }
            if (bccomp($this->numeric($value), '0', 4) < 0) {
                $this->issue($import, $row, $column, EstimateImportIssueSeverity::Error, 'estimate_import_decimal_negative');
                ++$errors;
            }
        }
        if ($errors > 0) {
            return [$quantity, $materialUnitPrice, $workUnitPrice, null, null, null, $errors, $warnings];
        }
        $materialTotal = $this->numeric($this->multiply($quantity, $materialUnitPrice));
        $workTotal = $this->numeric($this->multiply($quantity, $workUnitPrice));
        $total = $this->numeric($this->add($materialTotal, $workTotal));
        $fileTotals = [];
        foreach (['L' => $materialTotal, 'M' => $workTotal, 'N' => $total] as $column => $calculated) {
            $source = $this->decimal($sheet, $column.$row);
            if ($source === null || bccomp($source, '0', 6) < 0) {
                continue;
            }
            $source = MoneyMath::round($source);
            $fileTotals[$column] = $source;
            if (bccomp($source, $this->numeric($calculated), 2) !== 0) {
                $this->issue($import, $row, $column, EstimateImportIssueSeverity::Warning, 'estimate_import_total_recalculated', ['source' => $source, 'calculated' => $calculated]);
                ++$warnings;
            }
        }
        $materialTotal = $fileTotals['L'] ?? $materialTotal;
        $workTotal = $fileTotals['M'] ?? $workTotal;
        $total = $fileTotals['N'] ?? $this->numeric(MoneyMath::add($this->numeric($materialTotal), $this->numeric($workTotal)));

        return [$quantity, $materialUnitPrice, $workUnitPrice, $materialTotal, $workTotal, $total, $errors, $warnings];
    }

    /** @return numeric-string|null */
    public function decimal(Worksheet $sheet, string $coordinate): ?string
    {
        $value = $sheet->getCell($coordinate)->getCalculatedValue();
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            return null;
        }
        $value = str_replace(',', '.', trim((string)$value));
        if (!$this->isDecimal($value)) {
            return null;
        }

        return $value;
    }

    /** @param array<string, scalar|null> $parameters */
    private function issue(EstimateImport $import, ?int $row, ?string $column, EstimateImportIssueSeverity $severity, string $code, array $parameters = []): void
    {
        $this->entityManager->persist(new EstimateImportIssue($import, $row, $column, $severity, $code, $parameters));
    }

    /** @phpstan-assert-if-true numeric-string $value */
    private function isDecimal(string $value): bool
    {
        return preg_match('/^-?\d+(?:\.\d+)?$/', $value) === 1;
    }

    /** @return numeric-string */
    private function numeric(string $value): string
    {
        if (!$this->isDecimal($value)) {
            throw new \LogicException('Арифметическая операция вернула некорректное число.');
        }

        return $value;
    }

    /** @param numeric-string $left @param numeric-string $right @return numeric-string */
    private function multiply(string $left, string $right): string
    {
        return MoneyMath::multiply($left, $this->numeric($right));
    }

    /** @param numeric-string $left @param numeric-string $right @return numeric-string */
    private function add(string $left, string $right): string
    {
        return $this->numeric(MoneyMath::add($left, $this->numeric($right)));
    }
}
