<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Message;

use Cortex\Shared\Application\Message\AsyncMessageInterface;

final readonly class DeletePasswordResetLink implements AsyncMessageInterface
{
    public function __construct(public string $linkId)
    {
    }
}
