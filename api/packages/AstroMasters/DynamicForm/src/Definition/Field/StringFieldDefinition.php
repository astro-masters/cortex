<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Definition\ValidationMessageType;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use InvalidArgumentException;

class StringFieldDefinition extends FieldDefinition
{
    protected ?int $minLength = null;
    protected ?int $maxLength = null;
    protected ?string $pattern = null;
    protected ?string $format = null;

    final public function minLength(int $value): static
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Минимальная длина не может быть отрицательной.');
        }

        return $this->withStringOption('minLength', $value);
    }

    final public function maxLength(int $value): static
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Максимальная длина не может быть отрицательной.');
        }

        return $this->withStringOption('maxLength', $value);
    }

    final public function pattern(string $pattern): static
    {
        return $this->withStringOption('pattern', $pattern);
    }

    final public function format(string $format): static
    {
        return $this->withStringOption('format', $format);
    }

    protected function type(): string
    {
        return 'string';
    }

    /** @return array<string, int|string> */
    protected function schemaOptions(DynamicFormContext $context): array
    {
        return array_filter([
            'minLength' => $this->minLength,
            'maxLength' => $this->maxLength,
            'pattern' => $this->pattern,
            'format' => $this->format,
        ], static fn(mixed $value): bool => $value !== null);
    }

    private function withStringOption(string $property, int|string $value): static
    {
        $field = clone $this;
        $field->{$property} = $value;

        match ($property) {
            ValidationMessageType::minLength->name => $field->validationDefaultMessage
                ->addMessage(ValidationMessageType::minLength->name, ValidationMessageType::minLength->value),
            ValidationMessageType::maxLength->name => $field->validationDefaultMessage
                ->addMessage(ValidationMessageType::maxLength->name, ValidationMessageType::maxLength->value),
            ValidationMessageType::pattern->name => $field->validationDefaultMessage
                ->addMessage(ValidationMessageType::pattern->name, ValidationMessageType::pattern->value),
            default => null,
        };

        return $field;
    }

    public function getMinLength(): ?int
    {
        return $this->minLength;
    }

    public function getMaxLength(): ?int
    {
        return $this->maxLength;
    }

    protected function widget(): string
    {
        return 'text';
    }
}
