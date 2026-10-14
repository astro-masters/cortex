<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InventoryDocumentLineRequest
{
    public function __construct(
        #[Assert\NotBlank] public string $productId = '',
        #[Assert\NotBlank] #[Assert\Regex('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,4})?$/')] public string $quantity = '',
    ) {
    }
}
