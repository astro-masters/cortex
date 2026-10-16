<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Contract;

use Symfony\Component\Uid\Uuid;

interface StoredFileReaderInterface
{
    /** @return resource */
    public function openStream(Uuid $fileId): mixed;
}
