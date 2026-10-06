<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Enum;

enum ConfirmationMode: string
{
    case Required = 'required';
    case NotRequired = 'not_required';
    case Conditional = 'conditional';
}
