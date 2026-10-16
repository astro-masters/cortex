<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Dto;

final readonly class DynamicFormSubmit
{
    public function __construct(
        public string $method,
        public string $url,
    ) {
    }
}
