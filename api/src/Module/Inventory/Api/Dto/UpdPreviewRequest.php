<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdPreviewRequest
{
    public function __construct(#[Assert\NotBlank] #[Assert\Uuid] public string $fileId = '', #[Assert\NotBlank] #[Assert\Uuid] public string $contractId = '') {}
}
