<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryTransferRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryTransferResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;

final readonly class InventoryTransferManager
{
    public function __construct(private Connection $connection)
    {
    }

    public function transfer(InventoryTransferRequest $data, User $actor): InventoryTransferResource
    {
        $quantity = (string)$data->quantity;
        if ($data->sourceWarehouseId === $data->destinationWarehouseId || !$this->validQuantity($quantity)) {
            throw new InventoryException('Укажите разные склады и положительное количество.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_transfer_invalid');
        }
        /** @var numeric-string $quantity */
        if (bccomp($quantity, '0', 4) <= 0) {
            throw new InventoryException('Укажите разные склады и положительное количество.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_transfer_invalid');
        }

        return $this->connection->transactional(function (Connection $connection) use ($data, $actor, $quantity): InventoryTransferResource {
            $source = $connection->fetchAssociative('SELECT w.id, w.title, w.contract_id FROM inventory_warehouse w WHERE w.id = :id AND w.deleted_at IS NULL FOR UPDATE', ['id' => $data->sourceWarehouseId]);
            $destination = $connection->fetchAssociative('SELECT w.id, w.title, w.contract_id FROM inventory_warehouse w WHERE w.id = :id AND w.deleted_at IS NULL FOR UPDATE', ['id' => $data->destinationWarehouseId]);
            if ($source === false || $destination === false) {
                throw new InventoryException('Исходный или целевой склад не найден.', Response::HTTP_NOT_FOUND, 'inventory_transfer_warehouse_not_found');
            }
            foreach ([$source, $destination] as $warehouse) {
                if ($warehouse['contract_id'] === null || (int)$connection->fetchOne('SELECT COUNT(*) FROM project_contract WHERE id = :id AND status = :status', ['id' => $warehouse['contract_id'], 'status' => 'active']) === 0) {
                    throw new InventoryException('Перемещать можно только между складами действующих договоров.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_transfer_contract_inactive');
                }
            }

            $product = $connection->fetchAssociative('SELECT id, title FROM catalog_product WHERE id = :id AND deleted_at IS NULL FOR UPDATE', ['id' => $data->productId]);
            if ($product === false) {
                throw new InventoryException('Товар не найден.', Response::HTTP_NOT_FOUND, 'inventory_transfer_product_not_found');
            }

            $sourcePair = $connection->fetchAssociative('SELECT id FROM inventory_warehouse_product WHERE warehouse_id = :warehouse AND product_id = :product FOR UPDATE', ['warehouse' => $data->sourceWarehouseId, 'product' => $data->productId]);
            $sourceQuantity = $sourcePair === false ? '0' : (string)($connection->fetchOne('SELECT quantity FROM inventory_stock_balance WHERE warehouse_product_id = :pair FOR UPDATE', ['pair' => $sourcePair['id']]) ?: '0');
            /** @var non-empty-string&numeric-string $sourceQuantity */
            if ($sourcePair === false || bccomp($sourceQuantity, $quantity, 4) < 0) {
                throw new InventoryException('На исходном складе недостаточно товара.', Response::HTTP_CONFLICT, 'inventory_transfer_insufficient_balance');
            }

            $connection->executeStatement('UPDATE inventory_stock_balance SET quantity = quantity - :quantity, updated_at = NOW() WHERE warehouse_product_id = :pair', ['quantity' => $quantity, 'pair' => $sourcePair['id']]);
            $connection->executeStatement('INSERT INTO inventory_warehouse_product (warehouse_id, product_id) VALUES (:warehouse, :product) ON CONFLICT (warehouse_id, product_id) DO NOTHING', ['warehouse' => $data->destinationWarehouseId, 'product' => $data->productId]);
            $destinationPairId = $connection->fetchOne('SELECT id FROM inventory_warehouse_product WHERE warehouse_id = :warehouse AND product_id = :product FOR UPDATE', ['warehouse' => $data->destinationWarehouseId, 'product' => $data->productId]);
            $connection->executeStatement('INSERT INTO inventory_stock_balance (warehouse_product_id, quantity, updated_at) VALUES (:pair, :quantity, NOW()) ON CONFLICT (warehouse_product_id) DO UPDATE SET quantity = inventory_stock_balance.quantity + EXCLUDED.quantity, updated_at = NOW()', ['pair' => $destinationPairId, 'quantity' => $quantity]);

            $id = (string)$connection->fetchOne(
                'INSERT INTO inventory_stock_transfer (product_id, source_warehouse_id, destination_warehouse_id, quantity, actor_id, created_at) VALUES (:product, :source, :destination, :quantity, :actor, NOW()) RETURNING id',
                ['product' => $data->productId, 'source' => $data->sourceWarehouseId, 'destination' => $data->destinationWarehouseId, 'quantity' => $quantity, 'actor' => $actor->getId()->toRfc4122()],
            );

            return new InventoryTransferResource($id, $data->productId, $data->sourceWarehouseId, $data->destinationWarehouseId, $quantity, (new \DateTimeImmutable())->format(DATE_ATOM), $actor->getId()->toRfc4122(), $actor->getFio());
        });
    }

    private function validQuantity(string $quantity): bool
    {
        return preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $quantity) === 1;
    }
}
