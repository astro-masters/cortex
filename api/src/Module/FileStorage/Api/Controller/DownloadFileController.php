<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Api\Controller;

use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[AsController]
#[IsGranted('file.view')]
final readonly class DownloadFileController
{
    public function __construct(private StoredFileService $files)
    {
    }

    public function __invoke(string $id): StreamedResponse
    {
        $fileId = Uuid::fromString($id);
        $file = $this->files->get($fileId);
        $stream = $this->files->openStream($fileId);

        $response = new StreamedResponse(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        });
        $response->headers->set('Content-Type', $file->getMediaType());
        $response->headers->set('Content-Length', (string)$file->getSize());
        $response->headers->set(
            'Content-Disposition',
            HeaderUtils::makeDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                $file->getOriginalName(),
                $this->fallbackName($file->getOriginalName()),
            )
        );

        return $response;
    }

    private function fallbackName(string $originalName): string
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $extension = preg_replace('/[^a-zA-Z0-9]+/', '', $extension) ?? '';

        return $extension === '' ? 'download' : 'download.'.strtolower($extension);
    }
}
