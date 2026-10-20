<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Shared\Api\Response\PaginatedCollectionResponse;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<object> */
final readonly class ProductProvider implements ProviderInterface
{
    public function __construct(private ProductRepository $products, private CatalogResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            $page = $request instanceof Request ? max(1, $request->query->getInt('page', 1)) : 1;
            $size = $request instanceof Request ? min(100, max(1, $request->query->getInt('itemsPerPage', 30))) : 30;
            $title = $request instanceof Request ? trim((string)$request->query->get('title', '')) : '';
            $metricId = $request instanceof Request ? trim((string)$request->query->get('metricId', '')) : '';
            $title = $title === '' ? null : $title;
            $metricId = preg_match('/^[1-9][0-9]{0,18}$/', $metricId) ? $metricId : null;
            $items = array_map($this->resources->product(...), $this->products->findPage($page, $size, $title, $metricId));

            return new PaginatedCollectionResponse($items, $page, $size, $this->products->countSearch($title, $metricId));
        }
        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        if ($id === null) {
            return null;
        }
        $product = $this->products->findActive($id);

        return $product === null ? null : $this->resources->product($product);
    }
}
