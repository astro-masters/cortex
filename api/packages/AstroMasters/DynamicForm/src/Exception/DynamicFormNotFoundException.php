<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Exception;

final class DynamicFormNotFoundException extends \RuntimeException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Форма "%s" не найдена.', $code));
    }
}
