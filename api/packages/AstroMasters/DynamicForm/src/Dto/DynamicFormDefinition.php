<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Dto;

final readonly class DynamicFormDefinition
{
    /**
     * @param array<string, mixed> $schema
     * @param array{fields: list<array<string, mixed>>} $ui
     */
    public function __construct(
        public int $version,
        public array $schema,
        public array $ui,
    ) {
    }
}
