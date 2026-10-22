<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryReadRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Cortex\Shared\Api\Response\PaginatedCollectionResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** @implements ProviderInterface<object> */
final readonly class ProductProvider implements ProviderInterface
{
    public function __construct(
        private ProductRepository $products,
        private MeasurementUnitRepository $units,
        private CatalogResourceFactory $resources,
        private InventoryReadRepository $inventory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            if (!$request instanceof Request) {
                throw new \LogicException('Запрос коллекции товаров недоступен.');
            }
            if ($request->query->has('title') || $request->query->has('metricId') || $request->query->has('itemsPerPage')) {
                return $this->legacyCollection($request);
            }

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
        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        if ($id === null) {
            return null;
        }
        $product = $this->products->findActive($id);

        return $product === null ? null : $this->resources->product($product);
    }

    private function legacyCollection(Request $request): PaginatedCollectionResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $size = min(100, max(1, $request->query->getInt('itemsPerPage', 30)));
        $title = trim((string) $request->query->get('title', ''));
        $metricId = trim((string) $request->query->get('metricId', ''));
        $title = $title === '' ? null : $title;
        $metricId = preg_match('/^[1-9][0-9]{0,18}$/', $metricId) ? $metricId : null;
        $items = array_map($this->resources->product(...), $this->products->findPage($page, $size, $title, $metricId));

        return new PaginatedCollectionResponse($items, $page, $size, $this->products->countSearch($title, $metricId));
    }
}
