<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Service;

use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Contract\StoredFileReaderInterface;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\FileStorage\Infrastructure\Doctrine\StoredFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Throwable;
use Symfony\Component\Uid\Uuid;

readonly class StoredFileService implements StoredFileReaderInterface
{
    public function __construct(
        private ObjectStorageInterface $storage,
        private StoredFileRepository $files,
        private EntityManagerInterface $entityManager,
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

    public function delete(Uuid $fileId): void
    {
        $file = $this->get($fileId);
        $this->storage->delete($file->getObjectKey());

        try {
            $this->entityManager->remove($file);
            $this->entityManager->flush();
        } catch (Throwable $exception) {
            throw new FileStorageException(
                'Не удалось удалить метаданные файла.',
                500,
                'file_metadata_delete_failed',
                $exception,
            );
        }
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
}
