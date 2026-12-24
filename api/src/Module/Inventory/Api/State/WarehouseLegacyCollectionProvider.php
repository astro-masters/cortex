<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Application\Service\WarehouseResourceFactory;
use Cortex\Module\Inventory\Api\Resource\WarehouseResource;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Cortex\Shared\Api\State\ResourcePaginator;

final readonly class WarehouseLegacyCollectionProvider
{
    public function __construct(private WarehouseRepository $warehouses, private WarehouseResourceFactory $resources)
    {
    }

    /** @param array<string, mixed> $filters
     *  @return ResourcePaginator<WarehouseResource>
     */
    public function provide(array $filters): ResourcePaginator
    {
        $page = max(1, (int)($filters['page'] ?? 1));
        $size = min(100, max(1, (int)($filters['itemsPerPage'] ?? 30)));
        $items = array_map($this->resources->create(...), $this->warehouses->findPage($page, $size));

        return new ResourcePaginator($items, $page, $size, $this->warehouses->countActive());
    }
}
