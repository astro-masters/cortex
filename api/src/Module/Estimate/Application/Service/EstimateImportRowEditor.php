<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimateImportRowRequest;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Shared\Domain\Money\MoneyMath;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class EstimateImportRowEditor
{
    public function __construct(
        private EntityManagerInterface $em,
        private EstimateImportRowRepository $rows,
        private EstimateImportIssueRepository $issues,
        private CatalogProductResolutionInterface $catalog,
        private EstimateImportPreviewTotals $previewTotals
    ) {
    }

    public function update(EstimateImport $import, string $rowId, UpdateEstimateImportRowRequest $input): void
    {
        $this->em->wrapInTransaction(function () use ($import, $rowId, $input): void {
            $this->em->lock($import, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($import);
            if ($import->getState() !== EstimateImportState::PreviewReady) {
                throw new EstimateException('Редактировать можно только готовый предпросмотр.', Response::HTTP_CONFLICT, 'estimate_import_not_ready');
            }
            if (trim($input->externalCode) === '' || trim($input->name) === '') {
                throw new EstimateException(
                    'Укажите код и наименование строки.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_import_required_value_missing'
                );
            }
            $row = $this->rows->findByIdForImport($rowId, $import);
            if (!$row instanceof EstimateImportRow) {
                throw new EstimateException('Строка импорта не найдена.', Response::HTTP_NOT_FOUND, 'estimate_import_row_not_found');
            }
            $allRows = $this->rows->findForImport($import);
            $this->assertUniqueCode($row, $allRows, trim($input->externalCode));
            $this->assignParent($import, $row, $input->parentId);
            $group = $row->getType() === EstimateImportRowType::Group;
            $material = $row->getType() === EstimateImportRowType::Material;
            $quantity = $group ? null : $this->decimal($input->quantity, 14, 4, true);
            $price = $group ? null : $this->decimal($input->materialUnitPrice, 16, 2, true);
            $workPrice = $group ? null : ($material ? '0' : $this->decimal($input->workUnitPrice, 16, 2, true));
            $rate = $material ? $this->decimal($input->metricRate, 12, 6, false) : null;
            $unit = trim($input->unit ?? '') ?: null;
            if ($row->getType() === EstimateImportRowType::Work) {
                $metric = $this->catalog->resolveMetricId($unit, $import->getRequestedBy());
                if ($metric === null) {
                    throw new EstimateException('Единица работы отсутствует в справочнике.', Response::HTTP_UNPROCESSABLE_ENTITY, 'catalog_unit_unknown');
                }
                $row->setResolvedMetricId($metric);
            }
            $amountsUnchanged = !$group && $this->sameDecimal($quantity, $row->getQuantity(), 4)
                && $this->sameDecimal($price, $row->getMaterialUnitPrice(), 2)
                && $this->sameDecimal($workPrice, $row->getWorkUnitPrice(), 2);
            $materialTotal = null;
            $workTotal = null;
            $total = null;
            if ($quantity !== null && $price !== null && $workPrice !== null) {
                $materialTotal = MoneyMath::multiply($this->numeric($quantity), $this->numeric($price));
                $workTotal = MoneyMath::multiply($this->numeric($quantity), $this->numeric($workPrice));
                $total = MoneyMath::add($materialTotal, $workTotal);
                if (strlen(explode('.', $total)[0]) > 16) {
                    throw new EstimateException(
                        'Сумма строки превышает допустимое значение.',
                        Response::HTTP_UNPROCESSABLE_ENTITY,
                        'estimate_import_total_invalid'
                    );
                }
            }
            if ($amountsUnchanged) {
                $materialTotal = $row->getMaterialTotal();
                $workTotal = $row->getWorkTotal();
                $total = $row->getTotal();
            }
            $row->updatePreview(
                trim($input->externalCode),
                trim($input->name),
                $unit,
                $quantity,
                $price,
                $workPrice,
                $input->note,
                $input->accountMethod,
                $input->isNominalMaterial,
                $rate,
                $materialTotal,
                $workTotal,
                $total
            );
            $this->previewTotals->recalculateGroups($allRows);
            foreach ($this->issues->findForImport($import) as $issue) {
                if ($issue->getExcelRow() === $row->getExcelRow() && (!$amountsUnchanged || $issue->getCode() !== 'estimate_import_total_recalculated')) {
                    $this->em->remove($issue);
                }
            }
            $this->previewTotals->refreshCounters($import, count($allRows));
        });
    }

    /** @param list<EstimateImportRow> $allRows */
    private function assertUniqueCode(EstimateImportRow $row, array $allRows, string $code): void
    {
        foreach ($allRows as $other) {
            if ($other->getId() !== $row->getId() && $other->getExternalCode() === $code) {
                throw new EstimateException(
                    'Код строки уже используется в смете.',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    'estimate_import_external_code_duplicate'
                );
            }
        }
    }

    private function assignParent(EstimateImport $import, EstimateImportRow $row, ?string $parentId): void
    {
        if ($row->getType() === EstimateImportRowType::Group) {
            return;
        }
        $parent = $parentId === null ? null : $this->rows->findByIdForImport($parentId, $import);
        $expected = $row->getType() === EstimateImportRowType::Work ? EstimateImportRowType::Group : EstimateImportRowType::Work;
        if (!$parent instanceof EstimateImportRow || $parent->getType() !== $expected || $parent->getSortOrder() >= $row->getSortOrder()) {
            throw new EstimateException(
                'Выберите подходящую родительскую строку выше текущей.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'estimate_import_parent_not_found'
            );
        }
        $row->setParent($parent);
    }

    /** @return numeric-string|null */
    private function decimal(?string $value, int $integerDigits, int $scale, bool $required): ?string
    {
        $value = $value === null ? '' : str_replace(',', '.', trim($value));
        if ($value === '' && !$required) {
            return null;
        }
        if (!preg_match('/^\\d{1,'.$integerDigits.'}(?:\\.\\d{1,'.$scale.'})?$/', $value)) {
            throw new EstimateException(
                'Укажите неотрицательное число допустимой точности.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'estimate_import_decimal_invalid'
            );
        }

        return $this->numeric($value);
    }

    private function sameDecimal(?string $left, ?string $right, int $scale): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        return bccomp($this->numeric($left), $this->numeric($right), $scale) === 0;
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
