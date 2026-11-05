<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Inventory\Api\Resource\InventoryBalanceResource;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<object> */
final readonly class InventoryBalanceProvider implements ProviderInterface
{
    public function __construct(private InventoryReadRepository $inventory, private WarehouseRepository $warehouses)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            throw new \LogicException('Запрос остатков недоступен.');
        }
        if ($request->query->has('warehouseId')) {
            $filters = $request->query->all('filter');
            if (!array_key_exists('warehouseId', $filters)) {
                $filters['warehouseId'] = $request->query->get('warehouseId');
                $request->query->set('filter', $filters);
            }
        }
        $grid = GridQuery::fromRequest($request, ['query', 'contractId', 'warehouseId', 'positive'], ['productTitle', 'metricTitle', 'quantity', 'warehouseCount'], 30);
        if (isset($grid->filters['contractId']) && !Uuid::isValid($grid->filters['contractId'])) {
            throw new BadRequestHttpException('Недопустимый договор.');
        }
        if (isset($grid->filters['warehouseId']) && !preg_match('/^[1-9][0-9]{0,18}$/', $grid->filters['warehouseId'])) {
            throw new BadRequestHttpException('Недопустимый склад.');
        }
        if (isset($grid->filters['positive']) && !in_array($grid->filters['positive'], ['true', 'false'], true)) {
            throw new BadRequestHttpException('Некорректное значение фильтра наличия.');
        }
        $warehouseOptions = array_map(
            static fn($warehouse): array => ['id' => (string)$warehouse->getId(), 'title' => $warehouse->getTitle(), 'contractId' => $warehouse->getContract()?->getId()->toRfc4122()],
            $this->warehouses->findContractWarehouses(),
        );
        $rows = array_map(static fn(array $row): InventoryBalanceResource => new InventoryBalanceResource(
            (string)$row['product_id'],
            (string)$row['product_id'],
            (string)$row['product_title'],
            (string)$row['metric_id'],
            (string)$row['metric_title'],
            (string)$row['quantity'],
            (int)$row['warehouse_count'],
            (string)$row['warehouse_titles'],
            (string)$row['contract_numbers'],
        ), $this->inventory->findBalanceGridPage($grid));

        return new GridCollectionResponse([
            'code' => 'inventory-balances',
            'searchTitle' => 'названию материала',
            'columns' => [
                ['key' => 'productTitle', 'label' => 'Материал', 'sortable' => true, 'wrap' => true],
                ['key' => 'metricTitle', 'label' => 'Ед.', 'sortable' => true],
                ['key' => 'quantity', 'label' => 'Остаток', 'sortable' => true],
                ['key' => 'warehouseTitles', 'label' => 'Склады', 'sortable' => false, 'wrap' => true],
                ['key' => 'contractNumbers', 'label' => 'Договор', 'sortable' => false, 'wrap' => true],
            ],
            'filters' => [
                ['name' => 'contractId', 'key' => 'contractId', 'widget' => 'select', 'label' => 'Договор', 'placeholder' => 'Все договоры', 'items' => array_map(static fn($contract): array => ['id' => $contract->getId()->toRfc4122(), 'title' => $contract->getNumber()], $this->warehouses->findGridContracts())],
//                ['name' => 'warehouseId', 'key' => 'warehouseId', 'widget' => 'select', 'label' => 'Склад', 'placeholder' => 'Все склады', 'dependsOn' => 'contractId', 'items' => $warehouseOptions],
                ['name' => 'positive', 'key' => 'positive', 'widget' => 'checkbox', 'label' => 'Только с остатком'],
            ],
            'pagination' => ['defaultPerPage' => 30, 'allowedPerPage' => [30, 50, 100]],
        ], $rows, $grid, $this->inventory->countBalanceGrid($grid));
    }
}
