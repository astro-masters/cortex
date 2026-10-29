<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class WarehouseZoneRequest
{
    public function __construct(
        #[Assert\NotBlank] public string $warehouseId = '',
        #[Assert\NotBlank(normalizer: 'trim')] #[Assert\Length(max: 100)] public string $code = '',
        #[Assert\NotBlank(normalizer: 'trim')] #[Assert\Length(max: 255)] public string $title = '',
    ) {}
}
