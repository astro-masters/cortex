<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<object> */
final readonly class ProductProvider implements ProviderInterface
{
    public function __construct(
        private ProductRepository $products,
        private CatalogResourceFactory $resources,
        private ProductGridCollectionProvider $gridCollections,
        private ProductLegacyCollectionProvider $legacyCollections,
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
                return $this->legacyCollections->provide($request);
            }

            return $this->gridCollections->provide($request);
        }

        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        if ($id === null) {
            return null;
        }
        $product = $this->products->findActive($id);

        return $product === null ? null : $this->resources->product($product);
    }
}
