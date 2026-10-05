<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\State\Pagination\PaginatorInterface;
use ArrayIterator;
use Cortex\Module\Identity\Api\Resource\UserResource;
use IteratorAggregate;
use Traversable;

/**
 * @implements PaginatorInterface<UserResource>
 * @implements IteratorAggregate<mixed, UserResource>
 */
final readonly class UserPaginator implements PaginatorInterface, IteratorAggregate
{
    /** @param list<UserResource> $items */
    public function __construct(
        private array $items,
        private int $currentPage,
        private int $itemsPerPage,
        private int $totalItems,
    ) {
    }

    public function count(): int
    {
        return count($this->items);
    }

    /** @return Traversable<mixed, UserResource> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function getCurrentPage(): float
    {
        return (float) $this->currentPage;
    }

    public function getItemsPerPage(): float
    {
        return (float) $this->itemsPerPage;
    }

    public function getLastPage(): float
    {
        return (float) max(1, (int) ceil($this->totalItems / $this->itemsPerPage));
    }

    public function getTotalItems(): float
    {
        return (float) $this->totalItems;
    }
}
