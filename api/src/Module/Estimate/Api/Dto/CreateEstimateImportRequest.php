<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateEstimateImportRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $fileId,
        #[Assert\Uuid]
        public ?string $estimateId = null,
        #[Assert\Length(max: 255)]
        public ?string $name = null,
        #[Assert\Uuid]
        public ?string $contractId = null,
    ) {
    }
}
