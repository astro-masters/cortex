<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Definition\Field;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;

final class AutosuggestField extends ChoiceFieldDefinition
{
    /** @var array{url: string, queryParam?: string, minChars?: int, debounceMs?: int, responsePath?: string}|null */
    private ?array $datasource = null;

    public function datasource(
        string $url,
        ?string $queryParam = null,
        ?int $minChars = null,
        ?int $debounceMs = null,
        ?string $responsePath = null,
    ): self {
        if (trim($url) === '') {
            throw new \InvalidArgumentException('URL источника данных не может быть пустым.');
        }

        $field = clone $this;
        $field->datasource = array_filter([
            'url' => $url,
            'queryParam' => $queryParam,
            'minChars' => $minChars,
            'debounceMs' => $debounceMs,
            'responsePath' => $responsePath,
        ], static fn (mixed $value): bool => $value !== null);

        return $field;
    }

    /** @return list<string> */
    protected function type(): array
    {
        return ['string', 'number'];
    }

    protected function widget(): string
    {
        return 'autosuggest';
    }

    /** @return array<string, mixed> */
    protected function uiOptions(DynamicFormContext $context): array
    {
        if ($this->datasource === null) {
            throw new \LogicException(sprintf('Для поля "%s" не указан источник данных.', $this->name));
        }

        return [...parent::uiOptions($context), 'datasource' => $this->datasource];
    }
}
