<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Catalog\Domain\Enum\CatalogMatchStatus;
use Cortex\Module\Estimate\Api\Dto\EstimateImportCatalogResolutionRequest;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class EstimateImportCatalogResolutionManager
{
    public function __construct(
        private CatalogProductResolutionInterface $catalog,
        private EstimateImportRowRepository $rows,
        private EstimateImportIssueRepository $issues,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function resolve(EstimateImport $import, EstimateImportCatalogResolutionRequest $request, User $actor, bool $canUpdateCatalog): void
    {
        if ($import->getState() !== EstimateImportState::PreviewReady) {
            throw new EstimateException('Разрешать сопоставление можно только в предпросмотре.', Response::HTTP_CONFLICT, 'estimate_import_not_preview_ready');
        }
        $row = $this->rows->findByIdForImport($request->rowId, $import);
        if (!$row instanceof EstimateImportRow || $row->getType() !== EstimateImportRowType::Material) {
            throw new EstimateException('Строка товара в этом импорте не найдена.', Response::HTTP_NOT_FOUND, 'estimate_import_row_not_found');
        }

        if ($request->decision !== null) {
            $resolution = $this->catalog->resolve($row->getName(), $row->getUnit(), $row->getMetricRate());
            if ($resolution->status !== CatalogMatchStatus::Conflict || $resolution->reason !== 'metric_rate_conflict'
                || $resolution->productId === null || $resolution->unitId === null || $resolution->catalogMetricRate === null
                || $row->getMetricRate() === null) {
                throw new EstimateException(
                    'Для этой строки нет конфликта нормы, который можно разрешить.',
                    Response::HTTP_CONFLICT,
                    'estimate_catalog_rate_conflict_not_found'
                );
            }
            $this->assertExpectedValues($request, $resolution->productId, $resolution->unitId, $resolution->catalogMetricRate);
            $targetRate = $request->decision === 'use_catalog_rate' ? $resolution->catalogMetricRate : $row->getMetricRate();
            if ($request->decision === 'update_catalog_rate') {
                if (!$canUpdateCatalog) {
                    throw new EstimateException(
                        'Для изменения нормы товара требуется разрешение catalog.update.',
                        Response::HTTP_FORBIDDEN,
                        'catalog_update_denied'
                    );
                }
                if (!$this->catalog->updateMetricRate($resolution->productId, $resolution->unitId, $resolution->catalogMetricRate, $targetRate, $actor)) {
                    throw new EstimateException(
                        'Товар каталога изменился после предпросмотра; обновите сопоставление.',
                        Response::HTTP_CONFLICT,
                        'estimate_catalog_resolution_stale'
                    );
                }
                if (!is_numeric($targetRate)) {
                    throw new EstimateException('Норма товара указана неверно.', Response::HTTP_UNPROCESSABLE_ENTITY, 'metric_rate_invalid');
                }
                $targetRate = bcadd($targetRate, '0', 6);
            }
            $row->recordCatalogRateDecision($request->decision, $resolution->productId, $resolution->unitId, $targetRate, $targetRate);
        }

        $this->issues->removeCatalogIssues($import);
        $blockingErrors = $this->issues->countBlockingNonCatalogIssues($import);
        $catalogErrors = 0;
        foreach ($this->rows->findForImport($import) as $importRow) {
            if ($importRow->getType() === EstimateImportRowType::Work) {
                $metricId = $this->catalog->resolveMetricId($importRow->getUnit());
                $importRow->setResolvedMetricId($metricId);
                if ($metricId === null) {
                    $this->entityManager->persist(
                        new EstimateImportIssue(
                            $import,
                            $importRow->getExcelRow(),
                            'D',
                            EstimateImportIssueSeverity::Error,
                            'catalog_unit_unknown',
                        )
                    );
                    ++$catalogErrors;
                }
                continue;
            }
            if ($importRow->getType() !== EstimateImportRowType::Material) {
                continue;
            }
            $decision = $importRow->getCatalogRateDecision();
            $expectedProduct = $importRow->getCatalogExpectedProductId();
            $expectedMetric = $importRow->getCatalogExpectedMetricId();
            $expectedRate = $importRow->getCatalogExpectedMetricRate();
            $resolution = $this->catalog->resolve($importRow->getName(), $importRow->getUnit(), $importRow->getMetricRate());
            $importRow->setCatalogResolution(
                $resolution->status->value,
                $resolution->unitId,
                $resolution->productId,
                $resolution->reason,
                $resolution->catalogMetricRate
            );
            $effectiveStatus = $resolution->status;
            $effectiveReason = $resolution->reason;
            if ($decision === 'use_catalog_rate' && $resolution->status === CatalogMatchStatus::Conflict && $resolution->reason === 'metric_rate_conflict'
                && $expectedProduct !== null && $expectedMetric !== null
                && $resolution->productId === $expectedProduct && $resolution->unitId === $expectedMetric
                && $resolution->catalogMetricRate === $expectedRate && $expectedRate !== null) {
                $importRow->recordCatalogRateDecision($decision, $expectedProduct, $expectedMetric, $expectedRate, $expectedRate);
                $effectiveStatus = CatalogMatchStatus::Matched;
                $effectiveReason = null;
            } elseif ($decision !== null && $resolution->status !== CatalogMatchStatus::Matched) {
                $importRow->clearCatalogRateDecision();
            }

            $issue = $this->catalogIssue($import, $importRow, $effectiveStatus, $effectiveReason);
            if ($issue !== null) {
                $this->entityManager->persist($issue);
                ++$catalogErrors;
            }
        }
        $import->markPreviewReady($import->getRowsCount(), $blockingErrors + $catalogErrors, $import->getWarningsCount());
        $this->entityManager->flush();
    }

    private function assertExpectedValues(EstimateImportCatalogResolutionRequest $request, string $productId, string $metricId, string $metricRate): void
    {
        if ($request->expectedProductId !== $productId || $request->expectedMetricId !== $metricId || !is_numeric($request->expectedMetricRate) || !is_numeric(
                $metricRate
            )
            || bccomp($request->expectedMetricRate, $metricRate, 6) !== 0) {
            throw new EstimateException(
                'Ожидаемые значения товара каталога устарели; обновите предпросмотр.',
                Response::HTTP_CONFLICT,
                'estimate_catalog_resolution_stale'
            );
        }
    }

    private function catalogIssue(EstimateImport $import, EstimateImportRow $row, CatalogMatchStatus $status, ?string $reason): ?EstimateImportIssue
    {
        [$code, $column] = match ($status) {
            CatalogMatchStatus::Matched => [null, null],
            CatalogMatchStatus::New => $row->getMetricRate() === null ? ['catalog_metric_rate_required', 'G'] : [null, null],
            CatalogMatchStatus::Conflict => [
                $reason === 'metric_rate_conflict' ? 'catalog_metric_rate_conflict' : 'catalog_product_unit_conflict',
                $reason === 'metric_rate_conflict' ? 'G' : 'D',
            ],
            CatalogMatchStatus::Deleted => ['catalog_product_deleted', 'C'],
            CatalogMatchStatus::UnitUnknown => ['catalog_unit_unknown', 'D'],
        };

        return $code === null ? null : new EstimateImportIssue($import, $row->getExcelRow(), $column, EstimateImportIssueSeverity::Error, $code);
    }
}
