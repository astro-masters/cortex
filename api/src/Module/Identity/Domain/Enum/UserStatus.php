<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Enum;

enum UserStatus: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}
