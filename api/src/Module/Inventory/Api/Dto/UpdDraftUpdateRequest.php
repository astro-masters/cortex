<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\Dto;

final readonly class UpdDraftUpdateRequest
{
    /** @param array<string, mixed> $assignments */
    public function __construct(public array $assignments = [])
    {
    }
}
