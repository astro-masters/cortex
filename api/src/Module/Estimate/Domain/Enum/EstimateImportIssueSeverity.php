<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Domain\Enum;

enum EstimateImportIssueSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
