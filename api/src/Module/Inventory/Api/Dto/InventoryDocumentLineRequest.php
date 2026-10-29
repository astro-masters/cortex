<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InventoryDocumentLineRequest
{
    public function __construct(
        public ?string $productId = null,
        #[Assert\NotBlank] #[Assert\Regex('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,4})?$/')] public string $quantity = '',
        #[Assert\Length(max: 1000)] public ?string $title = null,
        public ?string $metricId = null,
        public ?string $zoneId = null,
    ) {
    }
}
