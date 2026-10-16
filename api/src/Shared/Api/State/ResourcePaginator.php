<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\State;

use ApiPlatform\State\Pagination\PaginatorInterface;
use IteratorAggregate;
use Traversable;

/**
 * @template T of object
 * @implements PaginatorInterface<T>
 * @implements IteratorAggregate<mixed, T>
 */
readonly class ResourcePaginator implements PaginatorInterface, IteratorAggregate
{
    /** @param list<T> $items */
    public function __construct(private array $items, private int $page, private int $size, private int $total)
    {
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        yield from $this->items;
    }

    public function getCurrentPage(): float
    {
        return (float)$this->page;
    }

    public function getItemsPerPage(): float
    {
        return (float)$this->size;
    }

    public function getLastPage(): float
    {
        return (float)max(1, (int)ceil($this->total / $this->size));
    }

    public function getTotalItems(): float
    {
        return (float)$this->total;
    }
}
