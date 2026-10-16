<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Enum;

enum InventoryDocumentType: string
{
    case Receipt = 'receipt';
    case ReceiptReversal = 'receipt_reversal';
}
