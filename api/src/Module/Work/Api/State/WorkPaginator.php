<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Api\State;

use ApiPlatform\State\Pagination\PaginatorInterface;
use Cortex\Module\Work\Api\Resource\WorkResource;
use IteratorAggregate;
use Traversable;

/**
 * @implements PaginatorInterface<WorkResource>
 * @implements IteratorAggregate<mixed, WorkResource>
 */
final readonly class WorkPaginator implements PaginatorInterface, IteratorAggregate
{
    /** @param list<WorkResource> $items */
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
