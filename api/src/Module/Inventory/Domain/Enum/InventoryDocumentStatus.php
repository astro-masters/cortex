<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Enum;

enum InventoryDocumentStatus: string
{
    case Draft = 'draft';
    case Posted = 'posted';
}
