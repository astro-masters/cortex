<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Shared\Domain\Money\MoneyMath;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EstimateImportPreviewNormalizer
{
    public function __construct(
        private EntityManagerInterface $em,
        private EstimateImportRowRepository $rows,
        private EstimateImportIssueRepository $issues,
        private EstimateImportPreviewTotals $previewTotals
    ) {
    }

    public function refresh(EstimateImport $import): void
    {
        $this->em->wrapInTransaction(function () use ($import): void {
            $this->em->lock($import, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($import);
            if ($import->getState() !== EstimateImportState::PreviewReady) {
                return;
            }
            $materialRows = [];
            $allRows = $this->rows->findForImport($import);
            $rowsByExcel = [];
            foreach ($allRows as $row) {
                $rowsByExcel[$row->getExcelRow()] = $row;
                if ($row->getType() === EstimateImportRowType::Material) {
                    $materialRows[$row->getExcelRow()] = true;
                }
            }
            foreach ($this->issues->findForImport($import) as $issue) {
                if (str_starts_with($issue->getCode(), 'catalog_') && $issue->getExcelRow() !== null && isset($materialRows[$issue->getExcelRow()])) {
                    $this->em->remove($issue);
                }
                $excelRow = $issue->getExcelRow();
                $source = $issue->getParameters()['source'] ?? null;
                $row = $excelRow === null ? null : ($rowsByExcel[$excelRow] ?? null);
                if ($issue->getCode() === 'estimate_import_total_recalculated' && $row instanceof EstimateImportRow && is_string($source) && is_numeric($source) && preg_match(
                        '/^\d{1,16}(?:\.\d{1,2})?$/',
                        $source
                    )) {
                    $material = $issue->getColumnName() === 'L' ? $source : $row->getMaterialTotal();
                    $work = $issue->getColumnName() === 'M' ? $source : $row->getWorkTotal();
                    $total = $issue->getColumnName() === 'N' ? $source : $row->getTotal();
                    if ($material !== null && $work !== null && $total !== null) {
                        $row->setCalculatedTotals($material, $work, $total);
                    }
                    $calculated = $this->calculateIssueAmount($row, $issue->getColumnName());
                    if ($calculated !== null) {
                        if (bccomp($source, $calculated, 2) === 0) {
                            $this->em->remove($issue);
                        } else {
                            $parameters = $issue->getParameters();
                            $parameters['calculated'] = $calculated;
                            $issue->setParameters($parameters);
                        }
                    }
                }
            }
            $this->previewTotals->recalculateGroups($allRows);
            $this->previewTotals->refreshCounters($import, $import->getRowsCount());
        });
    }

    /** @return numeric-string|null */
    private function calculateIssueAmount(EstimateImportRow $row, ?string $column): ?string
    {
        $quantity = $row->getQuantity();
        $price = $row->getMaterialUnitPrice();
        $workPrice = $row->getWorkUnitPrice();
        if ($quantity === null || $price === null || $workPrice === null
            || !is_numeric($quantity) || !is_numeric($price) || !is_numeric($workPrice)) {
            return null;
        }
        $material = MoneyMath::multiply($quantity, $price);
        $work = MoneyMath::multiply($quantity, $workPrice);

        return match ($column) {
            'L' => $material,
            'M' => $work,
            'N' => MoneyMath::add($material, $work),
            default => null,
        };
    }

}
