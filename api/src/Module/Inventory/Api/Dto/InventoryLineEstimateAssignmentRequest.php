<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InventoryLineEstimateAssignmentRequest
{
    /** @param list<string> $lineIds */
    public function __construct(
        #[Assert\Count(min: 1, max: 1000)]
        #[Assert\All([new Assert\Regex('/^[1-9][0-9]{0,18}$/')])]
        public array $lineIds = [],
        public ?string $estimatePositionId = null,
    ) {
    }
}
