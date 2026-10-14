<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\MessageHandler;

use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Message\DeleteStoredObject;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class DeleteStoredObjectHandler
{
    public function __construct(private ObjectStorageInterface $storage)
    {
    }

    public function __invoke(DeleteStoredObject $message): void
    {
        $this->storage->delete($message->objectKey);
    }
}
