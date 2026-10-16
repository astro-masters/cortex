<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

final class DateTimeField extends StringFieldDefinition
{
    protected function widget(): string
    {
        return 'datetime';
    }
}
