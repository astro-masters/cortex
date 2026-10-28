<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Enum;

enum BackgroundTaskState: string
{
    case Queued = 'queued';
    case Running = 'running';
    case WaitingUser = 'waiting_user';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
