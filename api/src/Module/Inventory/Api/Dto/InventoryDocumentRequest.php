<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InventoryDocumentRequest
{
    public function __construct(
        #[Assert\NotBlank] public string $warehouseId = '',
        #[Assert\NotBlank] #[Assert\Length(max: 100)] public string $number = '',
        #[Assert\NotBlank] #[Assert\Date] public string $documentDate = '',
        public ?string $sourceFileId = null,
        #[Assert\Length(max: 100)] public ?string $requestKey = null,
        public ?string $estimateVersionId = null,
    ) {
    }
}
