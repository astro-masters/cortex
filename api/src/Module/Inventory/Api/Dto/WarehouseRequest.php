<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class WarehouseRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $title = '',
        public ?string $description = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: 1000)]
        public string $address = '',
        public ?string $latitude = null,
        public ?string $longitude = null,
        #[Assert\Uuid]
        public ?string $contractId = null,
        #[Assert\Uuid]
        public ?string $responsibleUserId = null,
    ) {
    }
}
