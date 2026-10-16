<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;

final class MultiselectField extends ChoiceFieldDefinition
{
    protected function type(): string
    {
        return 'array';
    }

    protected function widget(): string
    {
        return 'multiselect';
    }

    /** @return array{items: array<string, list<string|int>|list<string>>} */
    protected function schemaOptions(DynamicFormContext $context): array
    {
        $values = $this->optionValues();

        return [
            'items' => $values === []
                ? ['type' => ['string', 'number']]
                : ['enum' => $values],
        ];
    }
}
