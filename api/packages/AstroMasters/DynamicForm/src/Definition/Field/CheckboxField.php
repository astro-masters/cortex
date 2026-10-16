<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

final class CheckboxField extends FieldDefinition
{
    protected function type(): string
    {
        return 'boolean';
    }

    protected function widget(): string
    {
        return 'checkbox';
    }
}
