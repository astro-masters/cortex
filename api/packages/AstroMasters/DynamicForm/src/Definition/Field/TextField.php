<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

final class TextField extends StringFieldDefinition
{
    protected function widget(): string
    {
        return 'text';
    }
}
