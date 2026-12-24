<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class ProductGridCollectionProvider
{
    public function __construct(
        private ProductRepository $products,
        private MeasurementUnitRepository $units,
        private CatalogResourceFactory $resources,
        private InventoryReadRepository $inventory,
    ) {
    }

    public function provide(Request $request): GridCollectionResponse
    {
        $grid = GridQuery::fromRequest($request, ['query', 'metricId', '>=createdAt', '<=createdAt'], ['title', 'metricTitle', 'metricRate', 'createdAt'], 30);
        if (isset($grid->filters['metricId']) && !preg_match('/^[1-9][0-9]{0,18}$/', $grid->filters['metricId'])) {
            throw new BadRequestHttpException('Недопустимая единица измерения.');
        }
        $unitOptions = array_map(
            static fn($unit): array => ['id' => (string) $unit->getId(), 'title' => $unit->getTitle()],
            $this->units->findAllActive(),
        );
        $products = $this->products->findGridPage($grid);
        $quantities = $this->inventory->findProductQuantities(array_map(
            static fn($product): string => (string)$product->getId(),
            $products,
        ));

        return new GridCollectionResponse([
            'code' => 'catalog-products',
            'searchTitle' => 'названию товара',
            'columns' => [
                ['key' => 'title', 'label' => 'Товар', 'sortable' => true, 'wrap' => true],
                ['key' => 'metricTitle', 'label' => 'Единица', 'sortable' => true],
                ['key' => 'quantity', 'label' => 'Количество', 'sortable' => false],
            ],
            'filters' => [
                ['name' => 'metricId', 'key' => 'metricId', 'widget' => 'select', 'label' => 'Единица измерения', 'placeholder' => 'Все единицы', 'items' => $unitOptions],
                ['name' => 'createdFrom', 'key' => 'createdAt', 'operator' => '>=', 'widget' => 'datetime', 'label' => 'Создан после'],
                ['name' => 'createdTo', 'key' => 'createdAt', 'operator' => '<=', 'widget' => 'datetime', 'label' => 'Создан до'],
            ],
            'pagination' => ['defaultPerPage' => 30, 'allowedPerPage' => [30, 50, 100]],
        ], array_map(
            fn($product) => $this->resources->product($product, $quantities[(string)$product->getId()] ?? '0.0000'),
            $products,
        ), $grid, $this->products->countGrid($grid));
    }
}
