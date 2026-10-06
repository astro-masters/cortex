<?php

declare(strict_types=1);

namespace Cortex\Shared\Application\Message;

interface TaskAwareMessageInterface extends AsyncMessageInterface
{
    public function taskId(): string;

    public function messageId(): string;
}
