<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Shared\Domain\Money\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

readonly class EstimateImportParser
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CatalogProductResolutionInterface $catalog,
        private EstimateImportWorkbookReader $workbooks,
        private EstimateImportRowValueParser $rowValues,
    ) {
    }

    /** @param resource $stream */
    public function parse(EstimateImport $import, mixed $stream, callable $progress): void
    {
        $spreadsheet = $this->workbooks->load($stream);
        try {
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
                }
                if ($code !== '' && isset($codes[$code])) {
                    $this->issue($import, $row, 'A', EstimateImportIssueSeverity::Error, 'estimate_import_external_code_duplicate', ['code' => $code]);
                    ++$errors;
                }
                if ($code !== '') {
                    $codes[$code] = true;
                }

                $parent = match ($type) {
                    EstimateImportRowType::Group => null,
                    EstimateImportRowType::Work => $currentGroup,
                    EstimateImportRowType::Material => $currentWork,
                };
                if (($type === EstimateImportRowType::Work && !$currentGroup instanceof EstimateImportRow)
                    || ($type === EstimateImportRowType::Material && !$currentWork instanceof EstimateImportRow)) {
                    $this->issue($import, $row, 'B', EstimateImportIssueSeverity::Error, 'estimate_import_parent_not_found');
                    ++$errors;
                }

                [$quantity, $materialUnitPrice, $workUnitPrice, $materialTotal, $workTotal, $total, $rowErrors, $rowWarnings] = $this->rowValues->values(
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
                $resolvedMetricId = null;
                if ($type === EstimateImportRowType::Material) {
                    $accountMethod = $this->nullableText($sheet, 'E'.$row);
                    if ($accountMethod !== null && mb_strlen($accountMethod) > 100) {
                        $this->issue($import, $row, 'E', EstimateImportIssueSeverity::Error, 'estimate_import_account_method_too_long');
                        ++$errors;
                        $accountMethod = mb_substr($accountMethod, 0, 100);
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
                    $sourceMetricRate = $this->rowValues->decimal($sheet, 'G'.$row);
                    $sourceRateText = $this->text($sheet, 'G'.$row);
                    if ($sourceRateText !== '' && ($sourceMetricRate === null || !$this->isMetricRate($sourceMetricRate))) {
                        $this->issue($import, $row, 'G', EstimateImportIssueSeverity::Error, 'estimate_import_metric_rate_invalid');
                        ++$errors;
                    } elseif ($sourceMetricRate !== null) {
                        $metricRate = bcadd($sourceMetricRate, '0', 6);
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
                if ($type === EstimateImportRowType::Work) {
                    $entity->setResolvedMetricId($resolvedMetricId);
                }
                $this->entityManager->persist($entity);
                if ($type === EstimateImportRowType::Group) {
                    $currentGroup = $entity;
                    $currentWork = null;
                    $groups[(string)spl_object_id($entity)] = ['row' => $entity, 'material' => '0.00', 'work' => '0.00'];
                } elseif ($type === EstimateImportRowType::Work) {
                    $currentWork = $entity;
                    if (!$currentGroup instanceof EstimateImportRow) continue;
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
            $spreadsheet->disconnectWorksheets();
        }
    }

    /** @param array<string, scalar|null> $parameters */
    private function issue(EstimateImport $import, ?int $row, ?string $column, EstimateImportIssueSeverity $severity, string $code, array $parameters = []): void
    {
        $this->entityManager->persist(new EstimateImportIssue($import, $row, $column, $severity, $code, $parameters));
    }

    private function text(Worksheet $sheet, string $coordinate): string
    {
        $value = $sheet->getCell($coordinate)->getCalculatedValue();

        return is_scalar($value) ? trim((string)$value) : '';
    }

    /** @return numeric-string */
    private function numeric(string $value): string
    {
        if (preg_match('/^-?\d+(?:\.\d+)?$/', $value) !== 1) {
            throw new \LogicException('Арифметическая операция вернула некорректное число.');
        }

        /** @var numeric-string $value */
        return $value;
    }

    /** @param numeric-string $left @param numeric-string $right @return numeric-string */
    private function add(string $left, string $right): string
    {
        return $this->numeric(MoneyMath::add($left, $this->numeric($right)));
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
