<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\FileStorage\Infrastructure\Doctrine\StoredFileRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class EstimateImportCleanup
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BackgroundTaskRepository $tasks,
        private TaskRealtimePublisher $realtime,
        private EstimateImportRepository $imports,
        private EstimateImportIssueRepository $issues,
        private EstimateImportRowRepository $rows,
        private StoredFileRepository $storedFiles,
        private StoredFileService $files,
    ) {
    }

    public function clear(EstimateImport $import): void
    {
        $task = $this->entityManager->wrapInTransaction(function () use ($import): BackgroundTask {
            $this->entityManager->lock($import, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($import);
            if (!in_array($import->getState(), [EstimateImportState::PreviewReady, EstimateImportState::Failed], true)) {
                throw new EstimateException('Очистить можно только завершённый неопубликованный разбор.', Response::HTTP_CONFLICT, 'estimate_import_cannot_clear');
            }
            $task = $this->tasks->find($import->getTaskId());
            if (!$task instanceof BackgroundTask) {
                throw new EstimateException('Фоновая задача импорта не найдена.', Response::HTTP_CONFLICT, 'estimate_import_task_not_found');
            }
            $this->entityManager->lock($task, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($task);
            $expected = $import->getState() === EstimateImportState::PreviewReady ? BackgroundTaskState::WaitingUser : BackgroundTaskState::Failed;
            if ($task->getState() !== $expected) {
                throw new EstimateException('Дождитесь завершения обработки сметы.', Response::HTTP_CONFLICT, 'estimate_import_busy');
            }
            $file = $this->storedFiles->find($import->getFileId());
            if ($file !== null) {
                $this->entityManager->lock($file, LockMode::PESSIMISTIC_WRITE);
                $this->entityManager->refresh($file);
                if ($this->imports->hasOtherImportForFile($import)) {
                    throw new EstimateException('Файл используется другим импортом сметы.', Response::HTTP_CONFLICT, 'estimate_import_file_in_use');
                }
            }
            $task->cancel();
            foreach ($this->issues->findForImport($import) as $issue) {
                $this->entityManager->remove($issue);
            }
            foreach ($this->rows->findForImport($import) as $row) {
                $this->entityManager->remove($row);
            }
            $this->entityManager->remove($import);
            if ($file !== null) {
                $this->files->delete($file->getId());
            } else {
                $this->entityManager->flush();
            }

            return $task;
        });
        $this->realtime->publish($task);
    }
}
