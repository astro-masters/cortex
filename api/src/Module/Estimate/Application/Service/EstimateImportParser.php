<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

readonly class EstimateImportParser
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CatalogProductResolutionInterface $catalog,
    ) {
    }

    /** @param resource $stream */
    public function parse(EstimateImport $import, mixed $stream, callable $progress): void
    {
        $temporaryFile = tmpfile();
        if (!is_resource($temporaryFile) || stream_copy_to_stream($stream, $temporaryFile) === false) {
            throw new \RuntimeException('Не удалось подготовить файл сметы к разбору.');
        }
        $metadata = stream_get_meta_data($temporaryFile);
        $path = $metadata['uri'] ?? null;
        if (!is_string($path)) {
            throw new \RuntimeException('Не удалось определить временный путь файла сметы.');
        }

        try {
            $reader = new Xlsx();
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName('РСС');
            if (!$sheet instanceof Worksheet) {
                $this->issue($import, null, null, EstimateImportIssueSeverity::Error, 'estimate_import_sheet_not_found');
                $import->markPreviewReady(0, 1, 0);

                return;
            }
            if ($this->text($sheet, 'A7') !== '№ пп' || $this->text($sheet, 'B7') !== 'Код' || $this->text($sheet, 'C7') !== 'Наименование работ') {
                $this->issue($import, 7, null, EstimateImportIssueSeverity::Error, 'estimate_import_header_invalid');
                $import->markPreviewReady(0, 1, 0);

                return;
            }

            $currentGroup = null;
            $currentWork = null;
            /** @var array<string, array{row: EstimateImportRow, material: numeric-string, work: numeric-string}> $groups */
            $groups = [];
            $codes = [];
            $rowsCount = 0;
            $errors = 0;
            $warnings = 0;
            $lastRow = $sheet->getHighestDataRow();
            for ($row = 9; $row <= $lastRow; ++$row) {
                $marker = $this->text($sheet, 'B'.$row);
                if ($marker === '') {
                    continue;
                }
                $type = EstimateImportRowType::fromMarker($marker);
                if ($type === null) {
                    continue;
                }
                $code = $this->text($sheet, 'A'.$row);
                $name = $this->text($sheet, 'C'.$row);
                if ($code === '' || $name === '') {
                    $this->issue($import, $row, $code === '' ? 'A' : 'C', EstimateImportIssueSeverity::Error, 'estimate_import_required_value_missing');
                    ++$errors;
                    continue;
                }
                if (isset($codes[$code])) {
                    $this->issue($import, $row, 'A', EstimateImportIssueSeverity::Error, 'estimate_import_external_code_duplicate', ['code' => $code]);
                    ++$errors;
                    continue;
                }
                $codes[$code] = true;

                $parent = match ($type) {
                    EstimateImportRowType::Group => null,
                    EstimateImportRowType::Work => $currentGroup,
                    EstimateImportRowType::Material => $currentWork,
                };
                if (($type === EstimateImportRowType::Work && !$currentGroup instanceof EstimateImportRow)
                    || ($type === EstimateImportRowType::Material && !$currentWork instanceof EstimateImportRow)) {
                    $this->issue($import, $row, 'B', EstimateImportIssueSeverity::Error, 'estimate_import_parent_not_found');
                    ++$errors;
                    continue;
                }

                [$quantity, $materialUnitPrice, $workUnitPrice, $materialTotal, $workTotal, $total, $rowErrors, $rowWarnings] = $this->values(
                    $sheet,
                    $row,
                    $type,
                    $import
                );
                $errors += $rowErrors;
                $warnings += $rowWarnings;
                $accountMethod = null;
                $isNominalMaterial = false;
                $metricRate = null;
                $catalogResolution = null;
                $resolvedMetricId = null;
                if ($type === EstimateImportRowType::Material) {
                    $accountMethod = $this->nullableText($sheet, 'E'.$row);
                    if ($accountMethod !== null && mb_strlen($accountMethod) > 100) {
                        $this->issue($import, $row, 'E', EstimateImportIssueSeverity::Error, 'estimate_import_account_method_too_long');
                        ++$errors;
                    }
                    $nominalMarker = mb_strtolower($this->text($sheet, 'F'.$row), 'UTF-8');
                    if ($nominalMarker !== '') {
                        if ($nominalMarker === 'x' || $nominalMarker === 'х') {
                            $isNominalMaterial = true;
                        } else {
                            $this->issue($import, $row, 'F', EstimateImportIssueSeverity::Error, 'estimate_import_nominal_marker_invalid');
                            ++$errors;
                        }
                    }
                    $sourceMetricRate = $this->decimal($sheet, 'G'.$row);
                    $sourceRateText = $this->text($sheet, 'G'.$row);
                    if ($sourceRateText !== '' && ($sourceMetricRate === null || !$this->isMetricRate($sourceMetricRate))) {
                        $this->issue($import, $row, 'G', EstimateImportIssueSeverity::Error, 'estimate_import_metric_rate_invalid');
                        ++$errors;
                    } elseif ($sourceMetricRate !== null) {
                        $metricRate = bcadd($sourceMetricRate, '0', 6);
                    }
                    $catalogResolution = $this->catalog->resolve(
                        $name,
                        $this->nullableText($sheet, 'D'.$row),
                        $metricRate,
                        $import->getRequestedBy(),
                    );
                    if ($catalogResolution->status->value === 'unit_unknown') {
                        $this->issue($import, $row, 'D', EstimateImportIssueSeverity::Error, 'catalog_unit_unknown');
                        ++$errors;
                    } elseif ($catalogResolution->status->value === 'deleted') {
                        $this->issue($import, $row, 'C', EstimateImportIssueSeverity::Error, 'catalog_product_deleted');
                        ++$errors;
                    } elseif ($catalogResolution->status->value === 'conflict') {
                        $column = $catalogResolution->reason === 'metric_rate_conflict' ? 'G' : 'D';
                        $this->issue($import, $row, $column, EstimateImportIssueSeverity::Error, 'catalog_'.$catalogResolution->reason);
                        ++$errors;
                    } elseif ($catalogResolution->status->value === 'new' && $metricRate === null) {
                        $this->issue($import, $row, 'G', EstimateImportIssueSeverity::Error, 'catalog_metric_rate_required');
                        ++$errors;
                    }
                } elseif ($type === EstimateImportRowType::Work) {
                    $resolvedMetricId = $this->catalog->resolveMetricId($this->nullableText($sheet, 'D'.$row), $import->getRequestedBy());
                    if ($resolvedMetricId === null) {
                        $this->issue($import, $row, 'D', EstimateImportIssueSeverity::Error, 'catalog_unit_unknown');
                        ++$errors;
                    }
                }
                $entity = new EstimateImportRow(
                    $import,
                    $parent,
                    $row,
                    ++$rowsCount,
                    $type,
                    $code,
                    $name,
                    $this->nullableText($sheet, 'D'.$row),
                    $quantity,
                    $materialUnitPrice,
                    $workUnitPrice,
                    $materialTotal,
                    $workTotal,
                    $total,
                    $this->nullableText($sheet, 'O'.$row),
                    $accountMethod,
                    $isNominalMaterial,
                    $metricRate,
                );
                if ($catalogResolution !== null) {
                    $entity->setCatalogResolution(
                        $catalogResolution->status->value,
                        $catalogResolution->unitId,
                        $catalogResolution->productId,
                        $catalogResolution->reason,
                        $catalogResolution->catalogMetricRate,
                    );
                } elseif ($type === EstimateImportRowType::Work) {
                    $entity->setResolvedMetricId($resolvedMetricId);
                }
                $this->entityManager->persist($entity);
                if ($type === EstimateImportRowType::Group) {
                    $currentGroup = $entity;
                    $currentWork = null;
                    $groups[(string)spl_object_id($entity)] = ['row' => $entity, 'material' => '0.00', 'work' => '0.00'];
                } elseif ($type === EstimateImportRowType::Work) {
                    $currentWork = $entity;
                    $groupId = (string)spl_object_id($currentGroup);
                    $group = $groups[$groupId] ?? null;
                    if ($group === null) {
                        throw new \LogicException('Группа работы не найдена при расчёте итогов.');
                    }
                    $group['material'] = $this->add($this->numeric($group['material']), $this->numeric($materialTotal ?? '0'));
                    $group['work'] = $this->add($this->numeric($group['work']), $this->numeric($workTotal ?? '0'));
                    $groups[$groupId] = $group;
                }
                if ($rowsCount % 50 === 0) {
                    $progress($rowsCount, $lastRow);
                }
            }
            foreach ($groups as $group) {
                $group['row']->setCalculatedTotals(
                    $this->numeric($group['material']),
                    $this->numeric($group['work']),
                    $this->add($this->numeric($group['material']), $this->numeric($group['work']))
                );
            }
            $import->markPreviewReady($rowsCount, $errors, $warnings);
            $progress($rowsCount, $rowsCount);
        } finally {
            fclose($temporaryFile);
        }
    }

    /** @param array<string, scalar|null> $parameters */
    private function issue(
        EstimateImport $import,
        ?int $row,
        ?string $column,
        EstimateImportIssueSeverity $severity,
        string $code,
        array $parameters = []
    ): void {
        $this->entityManager->persist(new EstimateImportIssue($import, $row, $column, $severity, $code, $parameters));
    }

    private function text(Worksheet $sheet, string $coordinate): string
    {
        $value = $sheet->getCell($coordinate)->getCalculatedValue();

        return is_scalar($value) ? trim((string)$value) : '';
    }

    /** @return array{?string, ?string, ?string, ?string, ?string, ?string, int, int} */
    private function values(Worksheet $sheet, int $row, EstimateImportRowType $type, EstimateImport $import): array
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
        foreach (['L' => $materialTotal, 'M' => $workTotal, 'N' => $total] as $column => $calculated) {
            $source = $this->decimal($sheet, $column.$row);
            if ($source !== null && bccomp($source, $this->numeric($calculated), 2) !== 0) {
                $this->issue(
                    $import,
                    $row,
                    $column,
                    EstimateImportIssueSeverity::Warning,
                    'estimate_import_total_recalculated',
                    ['source' => $source, 'calculated' => $calculated]
                );
                ++$warnings;
            }
        }

        return [$quantity, $materialUnitPrice, $workUnitPrice, $materialTotal, $workTotal, $total, $errors, $warnings];
    }

    /** @return numeric-string|null */
    private function decimal(Worksheet $sheet, string $coordinate): ?string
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
        return $this->round($this->numeric(bcmul($left, $this->numeric($right), 6)));
    }

    /** @param numeric-string $value @return numeric-string */
    private function round(string $value): string
    {
        return $this->numeric(bcadd($value, $this->numeric($value[0] === '-' ? '-0.005' : '0.005'), 2));
    }

    /** @param numeric-string $left @param numeric-string $right @return numeric-string */
    private function add(string $left, string $right): string
    {
        return $this->round($this->numeric(bcadd($left, $this->numeric($right), 6)));
    }

    private function nullableText(Worksheet $sheet, string $coordinate): ?string
    {
        $value = $this->text($sheet, $coordinate);

        return $value === '' ? null : $value;
    }

    private function isMetricRate(string $value): bool
    {
        return preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/', $value) === 1;
    }
}
