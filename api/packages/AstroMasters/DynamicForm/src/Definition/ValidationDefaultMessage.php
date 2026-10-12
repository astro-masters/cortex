<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition;

use AstroMasters\DynamicForm\Definition\Field\FieldDefinition;
use AstroMasters\DynamicForm\Definition\Field\StringFieldDefinition;
use DateTimeInterface;

class ValidationDefaultMessage
{
    /** @var array<string,string> */
    protected array $messages = [];

    public function __construct(
        private FieldDefinition $fieldDefinition,
    ) {
    }

    /** @return array<string, string> */
    public function getMessages(): array
    {
        return $this->messages;
    }

    /** @param array<string, string> $messages */
    public function setMessages(array $messages): ValidationDefaultMessage
    {
        $this->messages = $messages;

        return $this;
    }

    protected function getLabel(): string
    {
        $label = $this->fieldDefinition->getLabel();

        return !empty($label) ? $label : $this->fieldDefinition->name();
    }

    public function addMessage(string $validationKey, string $message): ValidationDefaultMessage
    {
        $label = $this->fieldDefinition->getLabel();
        $context = [
            'field' => !empty($label) ? $label : $this->fieldDefinition->name(),
        ];
        if ($this->fieldDefinition instanceof StringFieldDefinition) {
            $context['minLength'] = $this->fieldDefinition->getMinLength();
            $context['maxLength'] = $this->fieldDefinition->getMaxLength();
        }

        $this->messages[$validationKey] = static::interpolate($message, $context);

        return $this;
    }

    /** @param array<string, mixed> $context */
    public static function interpolate(string $message, array $context = []): string
    {
        if (!str_contains($message, '{')) {
            return $message;
        }

        if (count($context) === 0) {
            return $message;
        }

        $replacements = [];
        foreach ($context as $key => $val) {
            if (null === $val || is_scalar($val)) {
                $replacements["{{$key}}"] = $val;
            } elseif ($val instanceof DateTimeInterface) {
                $replacements["{{$key}}"] = $val->format('d.m.Y H:i:s');
            } else {
                $replacements["{{$key}}"] = '['.gettype($val).']';
            }
        }

        return strtr($message, $replacements);
    }

    public function isNotEmpty(): bool
    {
        return count($this->messages) > 0;
    }

    public function isEmpty(): bool
    {
        return count($this->messages) === 0;
    }

    public function setFieldDefinition(FieldDefinition $fieldDefinition): static
    {
        $this->fieldDefinition = $fieldDefinition;

        return $this;
    }


}
