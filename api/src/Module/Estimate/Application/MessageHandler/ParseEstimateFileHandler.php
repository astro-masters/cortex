<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\MessageHandler;

use Cortex\Module\Estimate\Application\Message\ParseEstimateFile;
use Cortex\Module\Estimate\Application\Service\EstimateImportParser;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\FileStorage\Application\Contract\StoredFileReaderInterface;
use Cortex\Shared\Application\Task\TaskFailedException;
use Cortex\Shared\Application\Task\TaskProgressReporterInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class ParseEstimateFileHandler
{
    public function __construct(
        private EstimateImportRepository $imports,
        private StoredFileReaderInterface $files,
        private EstimateImportParser $parser,
        private EntityManagerInterface $entityManager,
        private TaskProgressReporterInterface $progress
    ) {
    }

    public function __invoke(ParseEstimateFile $message): void
    {
        $import = $this->imports->findById($message->importId());
        if ($import === null) {
            throw new TaskFailedException('estimate_import_not_found', 'Импорт сметы не найден.');
        }
        if ($import->getState() !== EstimateImportState::Queued) {
            return;
        }
        $stream = $this->files->openStream($import->getFileId());
        if (!is_resource($stream)) {
            throw new TaskFailedException('estimate_import_file_unreadable', 'Не удалось прочитать файл сметы.');
        }
        try {
            $this->progress->report($message->taskId(), 'parsing', 0, null, 'rows', 'estimate.import.parsing');
            $this->entityManager->wrapInTransaction(function () use ($import, $stream, $message): void {
                $this->parser->parse($import, $stream, function (int $current, int $total) use ($message): void {
                    $this->progress->report($message->taskId(), 'parsing', $current, $total, 'rows', 'estimate.import.parsing');
                });
                $this->entityManager->flush();
            });
            $this->progress->waitForConfirmation($message->taskId(), 'preview_ready', 'estimate.import.preview_ready');
        } catch (TaskFailedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $import->markFailed();
            $this->entityManager->flush();
            throw new TaskFailedException('estimate_import_parse_failed', 'Не удалось разобрать файл сметы.', $exception);
        } finally {
            fclose($stream);
        }
    }
}
