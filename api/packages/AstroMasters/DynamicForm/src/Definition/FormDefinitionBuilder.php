<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition;

use AstroMasters\DynamicForm\Definition\Field\FieldDefinition;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Dto\DynamicFormDefinition;
use InvalidArgumentException;
use LogicException;

final readonly class FormDefinitionBuilder
{
    /** @param list<FieldDefinition> $fields */
    private function __construct(
        private array $fields,
    ) {
    }

    /** @param array<mixed|FieldDefinition> $fields */
    public static function make(array $fields): self
    {
        foreach ($fields as $field) {
            if (!$field instanceof FieldDefinition) {
                throw new InvalidArgumentException('Описание формы может содержать только поля динамической формы.');
            }
        }

        return new self(array_values($fields));
    }

    public function build(DynamicFormContext $context): DynamicFormDefinition
    {
        $properties = [];
        $uiFields = [];
        $required = [];

        foreach ($this->fields as $field) {
            $name = $field->name();

            if (isset($properties[$name])) {
                throw new LogicException(sprintf('Поле формы "%s" объявлено повторно.', $name));
            }

            $properties[$name] = $field->schema($context);
            $uiFields[] = $field->ui($context);

            if ($field->isRequired($context)) {
                $required[] = $name;
            }
        }

        return new DynamicFormDefinition(
            version: 1,
            schema: array_filter([
                '$schema' => 'https://json-schema.org/draft/2020-12/schema',
                'type' => 'object',
                'additionalProperties' => false,
                'required' => $required === [] ? null : $required,
                'properties' => $properties,
            ], static fn (mixed $value): bool => $value !== null),
            ui: ['fields' => $uiFields],
        );
    }
}
