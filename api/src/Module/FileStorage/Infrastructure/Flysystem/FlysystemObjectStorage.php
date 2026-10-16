<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Infrastructure\Flysystem;

use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Target;

readonly class FlysystemObjectStorage implements ObjectStorageInterface
{
    public function __construct(
        #[Target('files.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    public function writeStream(string $objectKey, mixed $stream): void
    {
        if (!is_resource($stream)) {
            throw new LogicException('Для записи файла требуется открытый поток.');
        }

        try {
            $this->storage->writeStream($objectKey, $stream, ['visibility' => 'private']);
        } catch (FilesystemException $exception) {
            throw new FileStorageException(
                'Не удалось сохранить файл в объектном хранилище.',
                503,
                'file_storage_unavailable',
                $exception,
            );
        }
    }

    public function readStream(string $objectKey): mixed
    {
        try {
            $stream = $this->storage->readStream($objectKey);
        } catch (FilesystemException $exception) {
            throw new FileStorageException(
                'Не удалось прочитать файл из объектного хранилища.',
                503,
                'file_storage_unavailable',
                $exception,
            );
        }

        if (!is_resource($stream)) {
            throw new FileStorageException(
                'Объектное хранилище вернуло некорректный поток файла.',
                503,
                'file_storage_invalid_stream',
            );
        }

        return $stream;
    }

    public function delete(string $objectKey): void
    {
        try {
            $this->storage->delete($objectKey);
        } catch (FilesystemException $exception) {
            throw new FileStorageException(
                'Не удалось удалить файл из объектного хранилища.',
                503,
                'file_storage_unavailable',
                $exception,
            );
        }
    }
}
