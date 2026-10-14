<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Domain\Enum;

enum CatalogMatchStatus: string
{
    case Matched = 'matched';
    case New = 'new';
    case Conflict = 'conflict';
    case Deleted = 'deleted';
    case UnitUnknown = 'unit_unknown';
}
