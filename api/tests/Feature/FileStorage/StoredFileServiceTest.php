<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\FileStorage;

use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use LogicException;
use Symfony\Component\Uid\Uuid;

final class StoredFileServiceTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testStoresMetadataAndReturnsOriginalContent(): void
    {
        $content = "Тестовое содержимое сметы\n";
        $stream = fopen('php://temp', 'w+b');
        self::assertIsResource($stream);
        fwrite($stream, $content);
        rewind($stream);

        $files = $this->service(StoredFileService::class);
        $storage = $this->service(ObjectStorageInterface::class);
        $storedFile = null;

        try {
            $storedFile = $files->store(
                'Смета.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                strlen($content),
                hash('sha256', $content),
                Uuid::v7(),
                $stream,
            );

            self::assertSame('Смета.xlsx', $storedFile->getOriginalName());
            self::assertSame(hash('sha256', $content), $storedFile->getChecksumSha256());
            self::assertInstanceOf(StoredFile::class, $this->repo(StoredFile::class)->find($storedFile->getId()));

            $readStream = $files->openStream($storedFile->getId());
            try {
                self::assertSame($content, stream_get_contents($readStream));
            } finally {
                fclose($readStream);
            }
        } finally {
            fclose($stream);
            if ($storedFile instanceof StoredFile) {
                $storage->delete($storedFile->getObjectKey());
            }
        }
    }

    /** @template T of object
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        if (!$service instanceof $id) {
            throw new LogicException(sprintf('Сервис %s недоступен в тестовом контейнере.', $id));
        }

        return $service;
    }
}
