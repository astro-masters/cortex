<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Shared\Domain\Money\MoneyMath;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EstimateImportPreviewTotals
{
    public function __construct(
        private EntityManagerInterface $em,
        private EstimateImportIssueRepository $issues
    ) {
    }

    /** @param list<EstimateImportRow> $allRows */
    public function recalculateGroups(array $allRows): void
    {
        /** @var array<int, array{material: numeric-string, work: numeric-string}> $totals */
        $totals = [];
        foreach ($allRows as $row) {
            if ($row->getType() !== EstimateImportRowType::Work || $row->getParent() === null) {
                continue;
            }
            $key = spl_object_id($row->getParent());
            $current = $totals[$key] ?? ['material' => '0.00', 'work' => '0.00'];
            $totals[$key] = [
                'material' => MoneyMath::add($current['material'], $this->numeric($row->getMaterialTotal() ?? '0')),
                'work' => MoneyMath::add($current['work'], $this->numeric($row->getWorkTotal() ?? '0')),
            ];
        }
        foreach ($allRows as $row) {
            if ($row->getType() !== EstimateImportRowType::Group) {
                continue;
            }
            $current = $totals[spl_object_id($row)] ?? ['material' => '0.00', 'work' => '0.00'];
            $row->setCalculatedTotals($current['material'], $current['work'], MoneyMath::add($current['material'], $current['work']));
        }
    }

    public function refreshCounters(EstimateImport $import, int $rowCount): void
    {
        $this->em->flush();
        $errors = 0;
        $warnings = 0;
        foreach ($this->issues->findForImport($import) as $issue) {
            if ($issue->getSeverity() === EstimateImportIssueSeverity::Error) {
                ++$errors;
            } else {
                ++$warnings;
            }
        }
        $import->markPreviewReady($rowCount, $errors, $warnings);
    }

    /** @return numeric-string */
    private function numeric(string $value): string
    {
        if (!is_numeric($value)) {
            throw new \LogicException('Некорректное значение суммы строки сметы.');
        }

        return $value;
    }
}
