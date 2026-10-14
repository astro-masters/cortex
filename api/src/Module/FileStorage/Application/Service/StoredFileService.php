<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Service;

use Cortex\Module\BackgroundTask\Application\Service\OutboxPublisher;
use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Contract\StoredFileReaderInterface;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\FileStorage\Application\Message\DeleteStoredObject;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\FileStorage\Infrastructure\Doctrine\StoredFileRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
use Throwable;

readonly class StoredFileService implements StoredFileReaderInterface
{
    public function __construct(
        private ObjectStorageInterface $storage,
        private StoredFileRepository $files,
        private EntityManagerInterface $entityManager,
        private OutboxPublisher $outbox,
    ) {
    }

    /** @param resource $stream */
    public function store(
        string $originalName,
        string $mediaType,
        int $size,
        string $checksumSha256,
        Uuid $uploadedById,
        mixed $stream,
    ): StoredFile {
        $file = new StoredFile(
            $this->normalizeOriginalName($originalName),
            $mediaType,
            $size,
            $checksumSha256,
            $uploadedById,
        );

        $written = false;
        try {
            $this->storage->writeStream($file->getObjectKey(), $stream);
            $written = true;
            $this->entityManager->persist($file);
            $this->entityManager->flush();
        } catch (Throwable $exception) {
            if ($written) {
                try {
                    $this->storage->delete($file->getObjectKey());
                } catch (Throwable) {
                    // Ошибка компенсации не должна скрывать исходную причину сбоя.
                }
            }

            if ($exception instanceof FileStorageException) {
                throw $exception;
            }

            throw new FileStorageException(
                'Не удалось сохранить метаданные файла.',
                500,
                'file_metadata_save_failed',
                $exception,
            );
        }

        return $file;
    }

    private function normalizeOriginalName(string $originalName): string
    {
        $name = $originalName
                |> trim(...)
                |> (fn($x) => str_replace('\\', '/', $x))
                |> basename(...);
        if ($name === '' || $name === '.' || $name === '..') {
            throw new FileStorageException('Укажите корректное имя файла.', 422, 'file_name_invalid');
        }

        return mb_substr($name, 0, 255);
    }

    public function delete(Uuid $fileId): void
    {
        $file = $this->get($fileId);

        try {
            $this->entityManager->wrapInTransaction(function () use ($file): void {
                $this->entityManager->remove($file);
                $this->outbox->enqueue(new DeleteStoredObject($file->getObjectKey()));
                $this->entityManager->flush();
            });
        } catch (ForeignKeyConstraintViolationException $exception) {
            throw new FileStorageException(
                'Файл используется в документации или другом объекте.',
                409,
                'file_in_use',
                $exception,
            );
        } catch (Throwable $exception) {
            if ($exception instanceof FileStorageException) {
                throw $exception;
            }
            throw new FileStorageException(
                'Не удалось удалить файл.',
                500,
                'file_metadata_delete_failed',
                $exception,
            );
        }
    }

    public function get(Uuid $fileId): StoredFile
    {
        $file = $this->files->find($fileId);
        if (!$file instanceof StoredFile) {
            throw new FileStorageException('Файл не найден.', 404, 'file_not_found');
        }

        return $file;
    }

    public function openStream(Uuid $fileId): mixed
    {
        return $this->storage->readStream($this->get($fileId)->getObjectKey());
    }
}
