<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Definition\ValidationDefaultMessage;
use AstroMasters\DynamicForm\Definition\ValidationMessageType;
use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use InvalidArgumentException;

abstract class FieldDefinition
{
    protected ?string $label = null;
    protected ?string $placeholder = null;
    protected ?string $help = null;
    protected bool $disabled = false;
    protected bool $disabledInEdit = false;
    protected bool $nullable = false;
    protected bool $hasDefault = false;
    protected mixed $default = null;
    protected bool $requiredInCreate = false;
    protected bool $requiredInEdit = false;
    /** @var array<string, string> */
    protected array $validationMessages = [];


    /** @var array<string, mixed> */
    protected array $rendererOptions = [];
    protected ValidationDefaultMessage $validationDefaultMessage;

    final protected function __construct(
        protected string $name
    ) {
        $this->validationDefaultMessage = new ValidationDefaultMessage($this);
    }

    public function __clone()
    {
        $this->validationDefaultMessage = clone $this->validationDefaultMessage;
        $this->validationDefaultMessage->setFieldDefinition($this);
    }

    final public static function make(string $name): static
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Имя поля не может быть пустым.');
        }

        return new static($name);
    }

    final public function name(): string
    {
        return $this->name;
    }

    final public function label(string $label): static
    {
        return $this->with('label', $label);
    }

    final public function placeholder(string $placeholder): static
    {
        return $this->with('placeholder', $placeholder);
    }

    final public function help(string $help): static
    {
        return $this->with('help', $help);
    }

    final public function disabled(bool $disabled = true): static
    {
        return $this->with('disabled', $disabled);
    }

    final public function disabledInEdit(): static
    {
        return $this->with('disabledInEdit', true);
    }

    final public function nullable(): static
    {
        return $this->with('nullable', true);
    }

    final public function default(mixed $default): static
    {
        $field = clone $this;
        $field->hasDefault = true;
        $field->default = $default;

        return $field;
    }

    final public function required(): static
    {
        $field = clone $this;
        $field->requiredInCreate = true;
        $field->requiredInEdit = true;

        $field->validationDefaultMessage
            ->addMessage(
                ValidationMessageType::required->name,
                ValidationMessageType::required->value
            );

        return $field;
    }

    final public function requiredInCreate(): static
    {
        return $this->with('requiredInCreate', true);
    }

    final public function requiredInEdit(): static
    {
        return $this->with('requiredInEdit', true);
    }

    final public function validationMessage(string $keyword, string $message): static
    {
        $field = clone $this;
        $field->validationMessages[$keyword] = $message;

        return $field;
    }

    final public function rendererOption(string $name, mixed $value): static
    {
        $field = clone $this;
        $field->rendererOptions[$name] = $value;

        return $field;
    }

    final public function isRequired(DynamicFormContext $context): bool
    {
        return $context->isEdit ? $this->requiredInEdit : $this->requiredInCreate;
    }

    /** @return array<string, mixed> */
    final public function schema(DynamicFormContext $context): array
    {
        $schema = ['type' => $this->resolvedType()];

        if ($this->label !== null) {
            $schema['title'] = $this->label;
        }

        if ($this->hasDefault) {
            $schema['default'] = $this->default;
        }

        return [...$schema, ...$this->schemaOptions($context)];
    }

    /** @return array<string, mixed> */
    final public function ui(DynamicFormContext $context): array
    {
        $ui = [
            'name' => $this->name,
            'widget' => $this->widget(),
        ];

        if ($this->placeholder !== null) {
            $ui['placeholder'] = $this->placeholder;
        }

        if ($this->help !== null) {
            $ui['help'] = $this->help;
        }

        if ($this->disabled || ($context->isEdit && $this->disabledInEdit)) {
            $ui['disabled'] = true;
        }

        if ($this->validationMessages !== [] || $this->validationDefaultMessage->isNotEmpty()) {
            $ui['validationMessages'] = array_merge(
                $this->validationDefaultMessage->getMessages(),
                $this->validationMessages
            );
        }

        if ($this->rendererOptions !== []) {
            $ui['rendererOptions'] = $this->rendererOptions;
        }

        return [...$ui, ...$this->uiOptions($context)];
    }

    /** @return string|list<string> */
    abstract protected function type(): string|array;

    abstract protected function widget(): string;

    /** @return array<string, mixed> */
    protected function schemaOptions(DynamicFormContext $context): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    protected function uiOptions(DynamicFormContext $context): array
    {
        return [];
    }

    /** @return string|list<string> */
    private function resolvedType(): string|array
    {
        $type = $this->type();

        if (!$this->nullable) {
            return $type;
        }

        return [...(is_array($type) ? $type : [$type]), 'null'];
    }

    private function with(string $property, mixed $value): static
    {
        $field = clone $this;
        $field->{$property} = $value;

        return $field;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getHelp(): ?string
    {
        return $this->help;
    }

}
