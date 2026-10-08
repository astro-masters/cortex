<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Api\Controller;

use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\FileStorage\Application\Service\FileResourceFactory;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
#[IsGranted('file.upload')]
final readonly class UploadFileController
{
    public function __construct(
        private StoredFileService $files,
        private FileResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function __invoke(
        #[MapUploadedFile(
            constraints: new Assert\File(maxSize: '60M'),
            name: 'file',
            validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
        )]
        UploadedFile $file,
    ): JsonResponse {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException('Требуется авторизация для загрузки файла.');
        }

        $path = $file->getPathname();
        $size = $file->getSize();
        $checksum = hash_file('sha256', $path);
        $stream = fopen($path, 'rb');
        if (!is_int($size) || !is_string($checksum) || !is_resource($stream)) {
            throw new FileStorageException('Не удалось прочитать загруженный файл.', 422, 'uploaded_file_unreadable');
        }

        try {
            $storedFile = $this->files->store(
                $file->getClientOriginalName(),
                $file->getMimeType() ?? 'application/octet-stream',
                $size,
                $checksum,
                $user->getId(),
                $stream,
            );
        } finally {
            fclose($stream);
        }

        return new JsonResponse($this->resources->create($storedFile), Response::HTTP_CREATED);
    }
}
