<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Enum;

enum EstimateImportState: string
{
    case Queued = 'queued';
    case PreviewReady = 'preview_ready';
    case Publishing = 'publishing';
    case Published = 'published';
    case Failed = 'failed';
}
