<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdConfirmRequest
{
    /**
     * @param array<string, string> $units
     * @param array<string, string> $zones
     */
    public function __construct(
        #[Assert\NotBlank] #[Assert\Uuid] public string $fileId = '',
        #[Assert\NotBlank] #[Assert\Regex('/^[a-f0-9]{64}$/')] public string $fileHash = '',
        #[Assert\NotBlank] public string $warehouseId = '',
        #[Assert\NotBlank] #[Assert\Length(max: 100)] public string $requestKey = '',
        public ?string $estimateVersionId = null,
        #[Assert\All([new Assert\Type('string')])] public array $units = [],
        #[Assert\All([new Assert\Type('string')])] public array $zones = [],
    ) {}
}
