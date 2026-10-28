<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateEstimateImportRowRequest
{
    public function __construct(
        #[Assert\NotBlank] #[Assert\Length(max: 100)] public string $externalCode = '',
        #[Assert\NotBlank] #[Assert\Length(max: 2000)] public string $name = '',
        #[Assert\Length(max: 100)] public ?string $unit = null,
        public ?string $quantity = null,
        public ?string $materialUnitPrice = null,
        public ?string $workUnitPrice = null,
        public ?string $note = null,
        #[Assert\Length(max: 100)] public ?string $accountMethod = null,
        public bool $isNominalMaterial = false,
        public ?string $metricRate = null,
        public ?string $parentId = null,
    ) {
    }
}
