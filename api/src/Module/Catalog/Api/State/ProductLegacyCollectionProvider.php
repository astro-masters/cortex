<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Shared\Api\Response\PaginatedCollectionResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class ProductLegacyCollectionProvider
{
    public function __construct(private ProductRepository $products, private CatalogResourceFactory $resources)
    {
    }

    public function provide(Request $request): PaginatedCollectionResponse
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
