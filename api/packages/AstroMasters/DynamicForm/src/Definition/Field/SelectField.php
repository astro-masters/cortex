<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;

final class SelectField extends ChoiceFieldDefinition
{
    /** @return list<string> */
    protected function type(): array
    {
        return ['string', 'number'];
    }

    protected function widget(): string
    {
        return 'select';
    }

    /** @return array{enum?: list<string|int>} */
    protected function schemaOptions(DynamicFormContext $context): array
    {
        $values = $this->optionValues();

        return $values === [] ? [] : ['enum' => $values];
    }
}
