<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Service;

use Cortex\Module\FileStorage\Api\Resource\FileResource;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;

class FileResourceFactory
{
    public function create(StoredFile $file): FileResource
    {
        return new FileResource(
            $file->getId()->toRfc4122(),
            $file->getOriginalName(),
            $file->getMediaType(),
            $file->getSize(),
            $file->getChecksumSha256(),
            $file->getUploadedById()->toRfc4122(),
            $file->getCreatedAt()->format(DATE_ATOM),
        );
    }
}
