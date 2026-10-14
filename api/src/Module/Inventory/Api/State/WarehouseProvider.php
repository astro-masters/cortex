<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Api\State\CatalogPaginator;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Application\Service\WarehouseResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;

/** @implements ProviderInterface<object> */
final readonly class WarehouseProvider implements ProviderInterface
{
    public function __construct(private WarehouseRepository $warehouses, private WarehouseResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $page = max(1, (int)($context['filters']['page'] ?? 1));
            $size = min(100, max(1, (int)($context['filters']['itemsPerPage'] ?? 30)));
            $items = array_map($this->resources->create(...), $this->warehouses->findPage($page, $size));

            return new CatalogPaginator($items, $page, $size, $this->warehouses->countActive());
        }
        $id = $uriVariables['id'] ?? null;
        $warehouse = is_string($id) && CatalogId::isValid($id) ? $this->warehouses->findActive($id) : null;

        return $warehouse === null ? null : $this->resources->create($warehouse);
    }
}
