<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Api\Controller;

use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[AsController]
#[IsGranted('file.delete')]
final readonly class DeleteFileController
{
    public function __construct(private StoredFileService $files)
    {
    }

    public function __invoke(string $id): Response
    {
        $this->files->delete(Uuid::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
