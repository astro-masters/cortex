<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Api\Dto\ProductRequest;
use Cortex\Module\Catalog\Api\Dto\ProductUpdateRequest;
use Cortex\Module\Catalog\Api\Resource\ProductResource;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Application\Service\ProductManager;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, ProductResource|null> */
final readonly class ProductProcessor implements ProcessorInterface
{
    public function __construct(
        private ProductRepository $products,
        private ProductManager $manager,
        private CatalogResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?ProductResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new CatalogException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof ProductRequest) {
                throw new \LogicException('Некорректные данные товара.');
            }

            return $this->resources->product($this->manager->create($data, $actor));
        }
        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        $product = $id !== null ? $this->products->findActive($id) : null;
        if ($product === null) {
            throw new CatalogException('Товар не найден.', Response::HTTP_NOT_FOUND, 'catalog_product_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($product, $actor);

            return null;
        }
        if (!$data instanceof ProductUpdateRequest) {
            throw new \LogicException('Некорректные данные товара.');
        }

        return $this->resources->product($this->manager->update($product, $data, $actor));
    }
}
