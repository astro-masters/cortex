<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Api\State\CatalogPaginator;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Api\Resource\WarehouseProductResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class WarehouseProductProvider implements ProviderInterface
{
    public function __construct(private WarehouseRepository $warehouses, private InventoryReadRepository $inventory)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $id = $uriVariables['warehouseId'] ?? null;
        $warehouse = is_string($id) && CatalogId::isValid($id) ? $this->warehouses->findActive($id) : null;
        if ($warehouse === null || $warehouse->getId() === null) {
            throw new InventoryException('Склад не найден.', Response::HTTP_NOT_FOUND, 'warehouse_not_found');
        }
        $page = max(1, (int)($context['filters']['page'] ?? 1));
        $size = min(100, max(1, (int)($context['filters']['itemsPerPage'] ?? 30)));
        $items = array_map(static fn(array $row): WarehouseProductResource => new WarehouseProductResource(
            (string)$row['id'], (string)$row['warehouse_id'], (string)$row['product_id'], (string)$row['product_title'],
            (string)$row['metric_id'], (string)$row['metric_title'], (string)$row['quantity'],
        ), $this->inventory->findWarehouseProducts($warehouse->getId(), $page, $size));

        return new CatalogPaginator($items, $page, $size, $this->inventory->countWarehouseProducts($warehouse->getId()));
    }
}
