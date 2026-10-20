<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Api\Resource\ProductWarehouseBalanceResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class ProductWarehouseBalanceProvider implements ProviderInterface
{
    public function __construct(private InventoryReadRepository $inventory)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $productId = CatalogId::normalizeUriVariable($uriVariables['productId'] ?? null);
        if ($productId === null) {
            throw new InventoryException('Товар не найден.', Response::HTTP_NOT_FOUND, 'catalog_product_not_found');
        }
        $details = $this->inventory->findProductBalanceDetails($productId);
        if ($details === null) {
            throw new InventoryException('Товар не найден.', Response::HTTP_NOT_FOUND, 'catalog_product_not_found');
        }

        return array_map(static fn(array $row): ProductWarehouseBalanceResource => new ProductWarehouseBalanceResource(
            (string)$row['warehouse_id'],
            (string)$row['warehouse_id'],
            (string)$row['warehouse_title'],
            (string)$row['quantity'],
        ), $this->inventory->findProductBalances($productId));
    }
}
