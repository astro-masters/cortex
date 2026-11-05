<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InventoryTransferRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Regex('/^[1-9][0-9]{0,18}$/')]
        public string $productId = '',
        #[Assert\NotBlank]
        #[Assert\Regex('/^[1-9][0-9]{0,18}$/')]
        public string $sourceWarehouseId = '',
        #[Assert\NotBlank]
        #[Assert\Regex('/^[1-9][0-9]{0,18}$/')]
        public string $destinationWarehouseId = '',
        #[Assert\NotBlank]
        #[Assert\Positive]
        public string|int|float $quantity = '',
    ) {
    }
}
