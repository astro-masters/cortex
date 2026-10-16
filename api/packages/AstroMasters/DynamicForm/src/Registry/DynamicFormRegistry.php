<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Registry;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Exception\DynamicFormNotFoundException;

final class DynamicFormRegistry
{
    /** @var iterable<DynamicFormBuilderInterface> */
    private iterable $builders;

    /** @var array<string, DynamicFormBuilderInterface>|null */
    private ?array $indexedBuilders = null;

    /** @param iterable<DynamicFormBuilderInterface> $builders */
    public function __construct(iterable $builders)
    {
        $this->builders = $builders;
    }

    public function get(string $code): DynamicFormBuilderInterface
    {
        $builders = $this->indexedBuilders();

        if (!isset($builders[$code])) {
            throw new DynamicFormNotFoundException($code);
        }

        return $builders[$code];
    }

    /** @return array<string, DynamicFormBuilderInterface> */
    private function indexedBuilders(): array
    {
        if ($this->indexedBuilders !== null) {
            return $this->indexedBuilders;
        }

        $builders = [];

        foreach ($this->builders as $builder) {
            $code = trim($builder->code());

            if ($code === '' || isset($builders[$code])) {
                throw new \LogicException('Конфигурация builders динамических форм некорректна.');
            }

            $builders[$code] = $builder;
        }

        return $this->indexedBuilders = $builders;
    }
}
