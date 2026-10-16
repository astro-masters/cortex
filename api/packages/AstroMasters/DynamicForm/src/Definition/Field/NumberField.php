<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;

final class NumberField extends FieldDefinition
{
    private bool $integer = false;
    private ?int $minimum = null;
    private ?int $maximum = null;

    public function integer(): self
    {
        $field = clone $this;
        $field->integer = true;

        return $field;
    }

    public function minimum(int $value): self
    {
        return $this->withNumberOption('minimum', $value);
    }

    public function maximum(int $value): self
    {
        return $this->withNumberOption('maximum', $value);
    }

    protected function type(): string
    {
        return $this->integer ? 'integer' : 'number';
    }

    protected function widget(): string
    {
        return 'number';
    }

    /** @return array<string, int> */
    protected function schemaOptions(DynamicFormContext $context): array
    {
        return array_filter([
            'minimum' => $this->minimum,
            'maximum' => $this->maximum,
        ], static fn (mixed $value): bool => $value !== null);
    }

    private function withNumberOption(string $property, int $value): self
    {
        $field = clone $this;
        $field->{$property} = $value;

        return $field;
    }
}
