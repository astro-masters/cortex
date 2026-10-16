<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Dto;

final readonly class DynamicFormResponse
{
    /** @param array<string, string|int|float|bool|null|list<string|int|float|bool|null>> $data */
    public function __construct(
        public string $code,
        public string $mode,
        public DynamicFormDefinition $definition,
        public DynamicFormSubmit $submit,
        public array $data = [],
    ) {
    }
}
