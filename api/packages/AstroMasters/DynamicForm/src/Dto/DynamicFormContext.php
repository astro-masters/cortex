<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Dto;

final readonly class DynamicFormContext
{
    public function __construct(
        public bool $isEdit,
        public string|int|null $primaryKey = null,
    ) {
    }
}
