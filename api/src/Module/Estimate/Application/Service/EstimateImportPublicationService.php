<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Message\PublishEstimateImport;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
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
        $import->markPublished($estimate);
        $this->entityManager->flush();
    }
}
