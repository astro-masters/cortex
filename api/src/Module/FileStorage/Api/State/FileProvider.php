<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\FileStorage\Api\Resource\FileResource;
use Cortex\Module\FileStorage\Application\Service\FileResourceFactory;
use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Cortex\Module\FileStorage\Infrastructure\Doctrine\StoredFileRepository;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<FileResource> */
readonly class FileProvider implements ProviderInterface
{
    public function __construct(
        private StoredFileRepository $files,
        private FileResourceFactory $resources,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?FileResource
    {
        $id = $uriVariables['id'] ?? null;
        $file = is_string($id) && Uuid::isValid($id) ? $this->files->find(Uuid::fromString($id)) : null;

        return $file instanceof StoredFile ? $this->resources->create($file) : null;
    }
}
