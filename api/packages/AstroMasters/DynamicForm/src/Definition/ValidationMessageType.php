<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition;

enum ValidationMessageType: string
{
    case required = 'Поле {field} надо обязательно заполнить';
    case minLength = 'Поле {field} не должно быть меньше {minLength} символов';
    case maxLength = 'Поле {field} не должно быть длиннее {maxLength} символов';
    case pattern = 'Поле {field} имеет неверный формат';
    case email = 'Введите правильный email';
}
