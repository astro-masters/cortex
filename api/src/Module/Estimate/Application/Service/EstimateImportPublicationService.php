<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Catalog\Application\Contract\CatalogPublicationInterface;
use Cortex\Module\Catalog\Domain\Enum\CatalogMatchStatus;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Message\PublishEstimateImport;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionProduct;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionWork;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
use Cortex\Module\Work\Domain\Entity\WorkItem;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

readonly class EstimateImportPublicationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BackgroundTaskRepository $tasks,
        private BackgroundTaskManager $taskManager,
        private EstimateImportRowRepository $rows,
        private EstimateVersionRepository $versions,
        private EstimateRepository $estimates,
        private CatalogProductResolutionInterface $catalogResolver,
        private CatalogPublicationInterface $catalogPublication,
    ) {
    }

    public function confirm(EstimateImport $import): void
    {
        if ($import->getState() !== EstimateImportState::PreviewReady || $import->getErrorsCount() > 0) {
            throw new EstimateException('Импорт нельзя опубликовать до успешного разбора.', Response::HTTP_CONFLICT, 'estimate_import_not_ready');
        }
        $task = $this->tasks->find($import->getTaskId());
        if (!$task instanceof BackgroundTask) {
            throw new EstimateException('Фоновая задача импорта не найдена.', Response::HTTP_CONFLICT, 'estimate_import_task_not_found');
        }
        $this->entityManager->wrapInTransaction(function () use ($import, $task): void {
            $import->markPublishing();
            $this->taskManager->continueAfterConfirmation(
                $task,
                new PublishEstimateImport($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122(), $import->getId()->toRfc4122())
            );
            $this->entityManager->flush();
        });
    }

    public function publish(EstimateImport $import): void
    {
        $this->entityManager->lock($import, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($import);
        if ($import->getState() === EstimateImportState::Published) {
            return;
        }
        if ($import->getState() !== EstimateImportState::Publishing) {
            throw new EstimateException('Импорт не ожидает публикации.', Response::HTTP_CONFLICT, 'estimate_import_not_publishing');
        }
        $contract = $import->getContract();
        if ($contract === null || $contract->getDeletedAt() !== null) {
            throw new EstimateException('Договор сметы не найден или удалён.', Response::HTTP_CONFLICT, 'estimate_import_contract_unavailable');
        }
        $this->entityManager->lock($contract, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($contract);
        $estimate = $import->getEstimate() ?? $this->estimates->findByContract($contract);
        if (!$estimate instanceof Estimate) {
            $estimate = new Estimate($import->getName() ?? 'Смета');
            $this->entityManager->persist($estimate);
        }
        $estimate->assignTo($contract);
        $version = new EstimateVersion($estimate, $import, $this->versions->nextNumber($estimate));
        $this->entityManager->persist($version);
        $positions = [];
        foreach ($this->rows->findForImport($import) as $row) {
            $parentId = $row->getParent()?->getId();
            $position = new EstimatePosition($version, $parentId === null ? null : ($positions[$parentId] ?? null), $row);
            $positions[$row->getId()] = $position;
            $this->entityManager->persist($position);
        }
        $this->entityManager->flush();

        $rows = $this->rows->findForImport($import);
        $materialRows = array_values(array_filter($rows, static fn($row): bool => $row->getType() === EstimateImportRowType::Material));
        usort(
            $materialRows,
            fn($left, $right): int => $this->catalogPublication->identityKey($left->getName()) <=> $this->catalogPublication->identityKey($right->getName())
        );
        $productsByIdentity = [];
        foreach ($materialRows as $row) {
            $key = $this->catalogPublication->identityKey($row->getName());
            if (isset($productsByIdentity[$key])) {
                continue;
            }
            $productsByIdentity[$key] = $this->publishMaterialProduct($row);
        }

        foreach ($rows as $row) {
            $position = $positions[$row->getId()] ?? null;
            if (!$position instanceof EstimatePosition) {
                throw new EstimateException('Не найдена опубликованная позиция сметы.', Response::HTTP_CONFLICT, 'estimate_import_position_missing');
            }
            if ($row->getType() === EstimateImportRowType::Material) {
                $product = $productsByIdentity[$this->catalogPublication->identityKey($row->getName())] ?? null;
                if (!$product instanceof \Cortex\Module\Catalog\Domain\Entity\Product) {
                    throw new EstimateException('Не удалось связать товар каталога со сметой.', Response::HTTP_CONFLICT, 'catalog_publication_failed');
                }
                $this->entityManager->persist(new EstimatePositionProduct($position, $product));
            } elseif ($row->getType() === EstimateImportRowType::Work) {
                $unit = $this->catalogPublication->resolveMeasurementUnit($row->getUnit());
                if ($unit === null || $unit->getId() === null || $unit->getId() !== $row->getResolvedMetricId()) {
                    throw new EstimateException('Единица работы отсутствует в каталоге.', Response::HTTP_CONFLICT, 'catalog_unit_unknown');
                }
                $this->entityManager->lock($unit, LockMode::PESSIMISTIC_WRITE);
                $this->entityManager->refresh($unit);
                if ($unit->getDeletedAt() !== null) {
                    throw new EstimateException('Единица работы удалена после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
                }
                $quantity = $row->getQuantity();
                $executionPrice = $row->getExecutionUnitPrice();
                $materialsPrice = $row->getAuxiliaryMaterialsUnitPrice();
                if ($quantity === null || $executionPrice === null || $materialsPrice === null) {
                    throw new EstimateException('В строке работы отсутствуют плановые значения.', Response::HTTP_CONFLICT, 'estimate_work_values_missing');
                }
                $work = new WorkItem($row->getName(), $unit, $quantity, $executionPrice, $materialsPrice, $import->getRequestedBy());
                $this->entityManager->persist($work);
                $this->entityManager->persist(new EstimatePositionWork($position, $work));
            }
        }
        $import->markPublished($estimate);
        $this->entityManager->flush();
    }

    private function publishMaterialProduct(\Cortex\Module\Estimate\Domain\Entity\EstimateImportRow $row): \Cortex\Module\Catalog\Domain\Entity\Product
    {
        $sourceRate = $row->getMetricRate();
        $resolution = $this->catalogResolver->resolve($row->getName(), $row->getUnit(), $sourceRate);
        $expectedProductId = $row->getCatalogProductId();
        $expectedMetricId = $row->getResolvedMetricId();
        $expectedMetricRate = $row->getCatalogMetricRate();
        $targetMetricRate = $row->getCatalogTargetMetricRate();

        if ($expectedMetricId === null || $targetMetricRate === null) {
            throw new EstimateException('Для товара каталога не подтверждены единица или норма.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }
        $isApprovedRateConflict = $row->getCatalogRateDecision() === 'use_catalog_rate'
            && $resolution->status === CatalogMatchStatus::Conflict
            && $resolution->reason === 'metric_rate_conflict'
            && $resolution->productId === $expectedProductId
            && $resolution->unitId === $expectedMetricId
            && $resolution->catalogMetricRate === $expectedMetricRate
            && $targetMetricRate === $expectedMetricRate;
        if ($resolution->status !== CatalogMatchStatus::New && $resolution->status !== CatalogMatchStatus::Matched && !$isApprovedRateConflict) {
            throw new EstimateException('Сопоставление товара изменилось после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }
        if ($resolution->unitId !== $expectedMetricId
            || ($expectedProductId !== null && $resolution->productId !== $expectedProductId)
            || ($resolution->status === CatalogMatchStatus::Matched && $resolution->catalogMetricRate !== $expectedMetricRate)
            || ($resolution->status === CatalogMatchStatus::New && $expectedProductId !== null)) {
            throw new EstimateException('Каталог изменился после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }

        return $this->catalogPublication->findOrCreateProduct(
            $row->getName(),
            $row->getUnit(),
            $expectedProductId,
            $expectedMetricId,
            $expectedMetricRate,
            $targetMetricRate,
            $row->getImport()->getRequestedBy(),
        );
    }
}
