<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use InvalidArgumentException;

/** @phpstan-type OptionItem array{id: string|int|null, title?: string|null, code?: string|null} */
abstract class ChoiceFieldDefinition extends FieldDefinition
{
    /** @var list<OptionItem> */
    protected array $items = [];

    /** @var list<OptionItem> */
    protected array $initialItems = [];

    /** @param OptionItem[] $items */
    final public function items(array $items): static
    {
        return $this->withChoiceOption('items', $this->normalizeItems($items));
    }

    /** @param OptionItem[] $items */
    final public function initialItems(array $items): static
    {
        return $this->withChoiceOption('initialItems', $this->normalizeItems($items));
    }

    /** @return list<string|int> */
    protected function optionValues(): array
    {
        return array_values(array_filter(
            array_map(static fn (array $item): string|int|null => $item['id'], $this->items),
            static fn (string|int|null $value): bool => $value !== null,
        ));
    }

    /** @return array<string, list<OptionItem>> */
    protected function uiOptions(DynamicFormContext $context): array
    {
        return array_filter([
            'items' => $this->items === [] ? null : $this->items,
            'initialItems' => $this->initialItems === [] ? null : $this->initialItems,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /** @param list<OptionItem> $value */
    private function withChoiceOption(string $property, array $value): static
    {
        $field = clone $this;
        $field->{$property} = $value;

        return $field;
    }

    /**
     * @param array<mixed> $items
     * @return list<OptionItem>
     */
    private function normalizeItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (!is_array($item) || !array_key_exists('id', $item)) {
                throw new InvalidArgumentException('Элемент списка поля должен содержать id.');
            }

            $id = $item['id'];
            if ($id !== null && !is_string($id) && !is_int($id)) {
                throw new InvalidArgumentException('ID элемента списка должен быть строкой, числом или null.');
            }

            $title = $item['title'] ?? null;
            if ($title !== null && !is_string($title)) {
                throw new InvalidArgumentException('Название элемента списка должно быть строкой или null.');
            }

            $code = $item['code'] ?? null;
            if ($code !== null && !is_string($code)) {
                throw new InvalidArgumentException('Код элемента списка должен быть строкой или null.');
            }

            $normalizedItem = ['id' => $id];
            if ($title !== null) {
                $normalizedItem['title'] = $title;
            }
            if ($code !== null) {
                $normalizedItem['code'] = $code;
            }

            $normalized[] = $normalizedItem;
        }

        return $normalized;
    }
}
