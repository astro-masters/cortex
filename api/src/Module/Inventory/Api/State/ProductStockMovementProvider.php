<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Api\Resource\ProductStockMovementResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class ProductStockMovementProvider implements ProviderInterface
{
    public function __construct(private InventoryReadRepository $inventory)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $productId = CatalogId::normalizeUriVariable($uriVariables['productId'] ?? null);
        if ($productId === null || $this->inventory->findProductBalanceDetails($productId) === null) {
            throw new InventoryException('Товар не найден.', Response::HTTP_NOT_FOUND, 'catalog_product_not_found');
        }

        return array_map(static fn(array $row): ProductStockMovementResource => new ProductStockMovementResource(
            (string)$row['id'],
            (string)$row['document_id'],
            (string)$row['document_number'],
            (string)$row['document_date'],
            (string)$row['warehouse_title'],
            (string)$row['quantity_delta'],
            (string)$row['document_type'],
            (string)$row['actor_name'],
            (string)$row['created_at'],
            isset($row['destination_warehouse_title']) ? (string)$row['destination_warehouse_title'] : null,
        ), $this->inventory->findProductMovements($productId));
    }
}
