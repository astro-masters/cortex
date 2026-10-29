<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Estimate;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportCleanup;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\FileStorage\Application\Message\DeleteStoredObject;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\ContractDocument;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use Symfony\Component\Uid\Uuid;

final class EstimateImportCleanupTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testClearsPreviewAndQueuesFileDeletion(): void
    {
        [$import, $file, $task] = $this->createImport();
        $row = new EstimateImportRow($import, null, 9, 1, EstimateImportRowType::Group, '1', 'Группа', null, null, null, null, null, null, null, null);
        $issue = new EstimateImportIssue($import, 9, 'C', EstimateImportIssueSeverity::Warning, 'test_warning');
        $this->em()->persist($row);
        $this->em()->persist($issue);
        $import->markPreviewReady(1, 0, 1);
        $task->start();
        $task->waitForUser('preview_ready', null, []);
        $this->em()->flush();
        $importId = $import->getId();
        $fileId = $file->getId();
        $objectKey = $file->getObjectKey();
        $taskId = $task->getId();
        $rowId = $row->getId();
        $issueId = $issue->getId();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        $cleanup->clear($import);
        $this->em()->clear();
        self::assertNull($this->repo(EstimateImport::class)->find($importId));
        self::assertNull($this->repo(StoredFile::class)->find($fileId));
        self::assertNull($this->repo(EstimateImportRow::class)->find($rowId));
        self::assertNull($this->repo(EstimateImportIssue::class)->find($issueId));
        $storedTask = $this->repo(BackgroundTask::class)->find($taskId);
        self::assertInstanceOf(BackgroundTask::class, $storedTask);
        self::assertSame(BackgroundTaskState::Cancelled, $storedTask->getState());
        $messages = $this->repo(OutboxMessage::class)->findBy(['messageClass' => DeleteStoredObject::class]);
        self::assertCount(1, $messages);
        self::assertSame($objectKey, json_decode($messages[0]->getPayload(), true, 512, JSON_THROW_ON_ERROR)['objectKey']);
    }

    public function testClearsFailedImportAndPreventsRetry(): void
    {
        [$import, $file, $task] = $this->createImport();
        $task->start();
        $task->fail('test_failure', 'Ошибка разбора');
        $import->markFailed();
        $this->em()->flush();
        $importId = $import->getId();
        $fileId = $file->getId();
        $taskId = $task->getId();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        $cleanup->clear($import);
        $this->em()->clear();
        self::assertNull($this->repo(EstimateImport::class)->find($importId));
        self::assertNull($this->repo(StoredFile::class)->find($fileId));
        $storedTask = $this->repo(BackgroundTask::class)->find($taskId);
        self::assertInstanceOf(BackgroundTask::class, $storedTask);
        self::assertSame(BackgroundTaskState::Cancelled, $storedTask->getState());
    }

    public function testRejectsCleanupWhileTaskIsRunning(): void
    {
        [$import, , $task] = $this->createImport();
        $import->markPreviewReady(0, 0, 0);
        $task->start();
        $this->em()->flush();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        $this->expectException(EstimateException::class);
        $cleanup->clear($import);
    }

    public function testRejectsCleanupOfPublishedImport(): void
    {
        [$import, , $task] = $this->createImport();
        $estimate = new Estimate('Опубликованная смета');
        $this->em()->persist($estimate);
        $import->markPreviewReady(0, 0, 0);
        $import->markPublishing();
        $import->markPublished($estimate);
        $task->start();
        $task->waitForUser('preview_ready', null, []);
        $this->em()->flush();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        $this->expectException(EstimateException::class);
        $cleanup->clear($import);
    }

    public function testRejectsCleanupWhenAnotherImportUsesFile(): void
    {
        [$import, $file, $task, $user] = $this->createImport();
        $import->markPreviewReady(0, 0, 0);
        $task->start();
        $task->waitForUser('preview_ready', null, []);
        $other = new EstimateImport(null, $file->getId(), str_repeat('a', 64), 'Другая смета', $user);
        $other->assignTask(Uuid::v7());
        $this->em()->persist($other);
        $this->em()->flush();
        $connection = $this->em()->getConnection();
        $fileId = $file->getId()->toRfc4122();
        $taskId = $task->getId()->toRfc4122();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        try {
            $cleanup->clear($import);
            self::fail('Нельзя удалить файл, используемый другим импортом.');
        } catch (EstimateException $exception) {
            self::assertSame('estimate_import_file_in_use', $exception->getErrorCode());
        }
        self::assertSame(2, (int)$connection->fetchOne('SELECT COUNT(*) FROM estimate_import WHERE file_id = ?', [$fileId]));
        self::assertSame(1, (int)$connection->fetchOne('SELECT COUNT(*) FROM file_storage_file WHERE id = ?', [$fileId]));
        self::assertSame('waiting_user', $connection->fetchOne('SELECT state FROM background_task WHERE id = ?', [$taskId]));
    }

    public function testReferencedFilePreventsAnyCleanup(): void
    {
        [$import, $file, $task, $user] = $this->createImport();
        $customer = new Customer('Заказчик', $user);
        $contract = new Contract('Д-CLEANUP', 'Москва', null, null, $user, $user, $customer);
        $document = new ContractDocument($contract, $file, $user);
        foreach ([$customer, $contract, $document] as $entity) {
            $this->em()->persist($entity);
        }
        $import->markPreviewReady(0, 0, 0);
        $task->start();
        $task->waitForUser('preview_ready', null, []);
        $this->em()->flush();
        $importId = $import->getId()->toRfc4122();
        $fileId = $file->getId()->toRfc4122();
        $taskId = $task->getId()->toRfc4122();
        $connection = $this->em()->getConnection();
        $cleanup = static::getContainer()->get(EstimateImportCleanup::class);
        self::assertInstanceOf(EstimateImportCleanup::class, $cleanup);
        try {
            $cleanup->clear($import);
            self::fail('Файл документа не должен удаляться.');
        } catch (FileStorageException $exception) {
            self::assertSame('file_in_use', $exception->getType());
        }
        self::assertSame(1, (int)$connection->fetchOne('SELECT COUNT(*) FROM estimate_import WHERE id = ?', [$importId]));
        self::assertSame(1, (int)$connection->fetchOne('SELECT COUNT(*) FROM file_storage_file WHERE id = ?', [$fileId]));
        self::assertSame('waiting_user', $connection->fetchOne('SELECT state FROM background_task WHERE id = ?', [$taskId]));
    }

    /** @return array{EstimateImport, StoredFile, BackgroundTask, User} */
    private function createImport(): array
    {
        $user = new User('cleanup-'.Uuid::v7().'@example.test', '+7'.random_int(9000000000, 9999999999), 'hash', 'Пользователь', 'Инженер');
        $file = new StoredFile('смета.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 10, str_repeat('a', 64), $user->getId());
        $import = new EstimateImport(null, $file->getId(), str_repeat('a', 64), 'Смета', $user);
        $task = new BackgroundTask('estimate.import', ConfirmationMode::Required, $user, 'estimate_import', $import->getId());
        $import->assignTask($task->getId());
        foreach ([$user, $file, $import, $task] as $entity) {
            $this->em()->persist($entity);
        }
        $this->em()->flush();

        return [$import, $file, $task, $user];
    }
}
