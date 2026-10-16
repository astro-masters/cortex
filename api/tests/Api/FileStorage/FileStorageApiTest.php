<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\FileStorage;

use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\FileStorage\Application\Message\DeleteStoredObject;
use Cortex\Module\FileStorage\Application\MessageHandler\DeleteStoredObjectHandler;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use LogicException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class FileStorageApiTest extends IdentityApiTestCase
{
    public function testAdministratorCanUploadReadMetadataAndDownloadFile(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));

        $content = "Небольшая тестовая смета\n";
        $path = tempnam(sys_get_temp_dir(), 'cortex-file-');
        self::assertIsString($path);
        file_put_contents($path, $content);

        try {
            $response = $this->client->request(Request::METHOD_POST, '/files', [
                'headers' => $this->csrfHeaders(),
                'extra' => [
                    'files' => [
                        'file' => new UploadedFile($path, 'Смета.txt', 'text/plain', test: true),
                    ],
                ],
            ]);

            self::assertCreated($response);
            $payload = $response->toArray();
            self::assertSame('Смета.txt', $payload['originalName']);
            self::assertSame(strlen($content), $payload['size']);
            self::assertSame(hash('sha256', $content), $payload['checksumSha256']);

            $id = $payload['id'];
            self::assertIsString($id);

            $metadata = $this->get('/files/'.$id);
            self::assertOk($metadata);
            self::assertSame($id, $metadata->toArray()['id']);

            $download = $this->get('/files/'.$id.'/content');
            self::assertOk($download);
            self::assertSame($content, $download->getContent());
            self::assertSame(['text/plain; charset=UTF-8'], $download->getHeaders(false)['content-type'] ?? []);

            $storedFile = $this->repo(StoredFile::class)->find($id);
            self::assertInstanceOf(StoredFile::class, $storedFile);

            self::assertNoContent($this->delete('/files/'.$id, $this->csrfHeaders()));
            self::assertNotFound($this->get('/files/'.$id));

            $outbox = $this->repo(OutboxMessage::class)->findOneBy(['messageClass' => DeleteStoredObject::class]);
            self::assertInstanceOf(OutboxMessage::class, $outbox);
            self::assertSame($storedFile->getObjectKey(), json_decode($outbox->getPayload(), true, flags: JSON_THROW_ON_ERROR)['objectKey']);
            $pendingStream = $this->storage()->readStream($storedFile->getObjectKey());
            fclose($pendingStream);

            $handler = static::getContainer()->get(DeleteStoredObjectHandler::class);
            self::assertInstanceOf(DeleteStoredObjectHandler::class, $handler);
            $handler(new DeleteStoredObject($storedFile->getObjectKey()));

            try {
                $this->storage()->readStream($storedFile->getObjectKey());
                self::fail('Содержимое удалённого файла осталось в объектном хранилище.');
            } catch (FileStorageException $exception) {
                self::assertSame('file_storage_unavailable', $exception->getType());
            }
        } finally {
            unlink($path);
        }
    }

    private function storage(): ObjectStorageInterface
    {
        $storage = static::getContainer()->get(ObjectStorageInterface::class);
        if (!$storage instanceof ObjectStorageInterface) {
            throw new LogicException('Объектное хранилище недоступно в тестовом контейнере.');
        }

        return $storage;
    }

    public function testUploadRequiresCsrfToken(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));

        $response = $this->upload('csrf.txt', 'csrf', []);

        self::assertForbidden($response);
        self::assertSame('invalid_csrf_token', $response->toArray(false)['type']);
    }

    /** @param array<string, string> $headers */
    private function upload(string $name, string $content, array $headers): ResponseInterface
    {
        $path = tempnam(sys_get_temp_dir(), 'cortex-file-');
        self::assertIsString($path);
        file_put_contents($path, $content);

        try {
            return $this->client->request(Request::METHOD_POST, '/files', [
                'headers' => $headers,
                'extra' => [
                    'files' => [
                        'file' => new UploadedFile($path, $name, 'text/plain', test: true),
                    ],
                ],
            ]);
        } finally {
            unlink($path);
        }
    }

    public function testUploadRequiresPermission(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));

        $response = $this->upload('forbidden.txt', 'forbidden', $this->csrfHeaders());

        self::assertForbidden($response);
        self::assertSame('access_denied', $response->toArray(false)['type']);
    }

    public function testDownloadRequiresPermission(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));

        $upload = $this->upload('private.txt', 'private', $this->csrfHeaders());
        self::assertCreated($upload);
        $id = $upload->toArray()['id'];
        self::assertIsString($id);
        $storedFile = $this->repo(StoredFile::class)->find($id);
        self::assertInstanceOf(StoredFile::class, $storedFile);

        try {
            $this->client->getCookieJar()->clear();
            self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));

            $response = $this->get('/files/'.$id.'/content');

            self::assertForbidden($response);
            self::assertSame('access_denied', $response->toArray(false)['type']);
        } finally {
            $this->storage()->delete($storedFile->getObjectKey());
        }
    }

    public function testDeleteRequiresCsrfToken(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));

        $upload = $this->upload('csrf-delete.txt', 'csrf-delete', $this->csrfHeaders());
        self::assertCreated($upload);
        $id = $upload->toArray()['id'];
        self::assertIsString($id);
        $storedFile = $this->repo(StoredFile::class)->find($id);
        self::assertInstanceOf(StoredFile::class, $storedFile);

        try {
            $response = $this->delete('/files/'.$id);

            self::assertForbidden($response);
            self::assertSame('invalid_csrf_token', $response->toArray(false)['type']);
            self::assertInstanceOf(StoredFile::class, $this->repo(StoredFile::class)->find($id));
        } finally {
            $this->storage()->delete($storedFile->getObjectKey());
        }
    }

    public function testDeleteRequiresPermission(): void
    {
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));

        $upload = $this->upload('private-delete.txt', 'private-delete', $this->csrfHeaders());
        self::assertCreated($upload);
        $id = $upload->toArray()['id'];
        self::assertIsString($id);
        $storedFile = $this->repo(StoredFile::class)->find($id);
        self::assertInstanceOf(StoredFile::class, $storedFile);

        try {
            $this->client->getCookieJar()->clear();
            self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));

            $response = $this->delete('/files/'.$id, $this->csrfHeaders());

            self::assertForbidden($response);
            self::assertSame('access_denied', $response->toArray(false)['type']);
            self::assertInstanceOf(StoredFile::class, $this->repo(StoredFile::class)->find($id));
        } finally {
            $this->storage()->delete($storedFile->getObjectKey());
        }
    }
}
