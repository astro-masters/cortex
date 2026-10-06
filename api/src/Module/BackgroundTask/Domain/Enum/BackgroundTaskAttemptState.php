<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Enum;

enum BackgroundTaskAttemptState: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
