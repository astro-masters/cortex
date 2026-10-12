<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Contract;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormResponse;

interface DynamicFormBuilderInterface
{
    public function code(): string;

    public function build(DynamicFormContext $context): DynamicFormResponse;

    public function collectionUrl(): string;
}
