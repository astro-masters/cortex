<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Application\Message;

use Cortex\Shared\Application\Message\AsyncMessageInterface;

readonly class DeleteStoredObject implements AsyncMessageInterface
{
    public function __construct(public string $objectKey)
    {
    }
}
