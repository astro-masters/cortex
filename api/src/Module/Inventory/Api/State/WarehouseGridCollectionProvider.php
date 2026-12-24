<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use Cortex\Module\Inventory\Application\Service\WarehouseResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Uid\Uuid;

final readonly class WarehouseGridCollectionProvider
{
    public function __construct(private WarehouseRepository $warehouses, private WarehouseResourceFactory $resources)
    {
    }

    public function provide(Request $request): GridCollectionResponse
    {
        $grid = GridQuery::fromRequest($request, ['query', 'contractId', 'estimateId'], ['title', 'address'], 30);
        if (isset($grid->filters['contractId']) && !Uuid::isValid($grid->filters['contractId'])) {
            throw new BadRequestHttpException('Некорректный идентификатор договора.');
        }
        if (isset($grid->filters['estimateId']) && !Uuid::isValid($grid->filters['estimateId'])) {
            throw new BadRequestHttpException('Некорректный идентификатор сметы.');
        }

        return new GridCollectionResponse([
            'code' => 'inventory-warehouses',
            'searchTitle' => 'названию склада',
            'columns' => [
                ['key' => 'title', 'label' => 'Название', 'sortable' => true],
                ['key' => 'address', 'label' => 'Адрес', 'sortable' => true, 'wrap' => true],
            ],
            'filters' => [
                ['name' => 'contractId', 'key' => 'contractId', 'widget' => 'select', 'label' => 'Договор', 'placeholder' => 'Все договоры', 'items' => array_map(static fn($contract): array => ['id' => $contract->getId()->toRfc4122(), 'title' => $contract->getNumber()], $this->warehouses->findGridContracts())],
                ['name' => 'estimateId', 'key' => 'estimateId', 'widget' => 'select', 'label' => 'Смета', 'placeholder' => 'Все сметы', 'items' => array_map(static fn($estimate): array => ['id' => $estimate->getId()->toRfc4122(), 'title' => $estimate->getName()], $this->warehouses->findGridEstimates())],
            ],
            'pagination' => ['defaultPerPage' => 30, 'allowedPerPage' => [30, 50, 100]],
        ], array_map($this->resources->create(...), $this->warehouses->findGridPage($grid)), $grid, $this->warehouses->countGrid($grid));
    }
}
