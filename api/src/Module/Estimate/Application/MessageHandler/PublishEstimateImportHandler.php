<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\MessageHandler;

use Cortex\Module\Estimate\Application\Message\PublishEstimateImport;
use Cortex\Module\Estimate\Application\Service\EstimateImportPublicationService;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Shared\Application\Task\TaskFailedException;
use Cortex\Shared\Application\Task\TaskProgressReporterInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class PublishEstimateImportHandler
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportPublicationService $publication,
        private EntityManagerInterface $entityManager,
        private TaskProgressReporterInterface $progress
    ) {
    }

    public function __invoke(PublishEstimateImport $message): void
    {
        $import = $this->imports->findById($message->importId());
        if ($import === null) {
            throw new TaskFailedException('estimate_import_not_found', 'Импорт сметы не найден.');
        }
        try {
            $this->progress->report($message->taskId(), 'publishing', 0, 1, 'versions', 'estimate.import.publishing');
            $this->entityManager->wrapInTransaction(function () use ($import): void {
                $this->publication->publish($import);
            });
            $this->progress->report($message->taskId(), 'publishing', 1, 1, 'versions', 'estimate.import.publishing');
        } catch (TaskFailedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new TaskFailedException('estimate_import_publish_failed', 'Не удалось опубликовать смету.', $exception);
        }
    }
}
