<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

final class TextareaField extends StringFieldDefinition
{
    protected function widget(): string
    {
        return 'textarea';
    }
}
