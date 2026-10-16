<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Contract;

interface ObjectStorageInterface
{
    /** @param resource $stream */
    public function writeStream(string $objectKey, mixed $stream): void;

    /** @return resource */
    public function readStream(string $objectKey): mixed;

    public function delete(string $objectKey): void;
}
