<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\WarehouseRequest;
use Cortex\Module\Inventory\Api\Resource\WarehouseResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\WarehouseManager;
use Cortex\Module\Inventory\Application\Service\WarehouseResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProcessorInterface<object|null, WarehouseResource|null> */
final readonly class WarehouseProcessor implements ProcessorInterface
{
    public function __construct(
        private WarehouseRepository $warehouses,
        private WarehouseManager $manager,
        private WarehouseResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?WarehouseResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof WarehouseRequest) {
                throw new \LogicException('Некорректные данные склада.');
            }

            return $this->resources->create($this->manager->create($data, $actor));
        }
        $id = $uriVariables['id'] ?? null;
        $warehouse = is_string($id) && CatalogId::isValid($id) ? $this->warehouses->findActive($id) : null;
        if ($warehouse === null) {
            throw new InventoryException('Склад не найден.', Response::HTTP_NOT_FOUND, 'warehouse_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($warehouse, $actor);

            return null;
        }
        if (!$data instanceof WarehouseRequest) {
            throw new \LogicException('Некорректные данные склада.');
        }

        $request = $context['request'] ?? null;
        $contractProvided = $request instanceof Request && array_key_exists('contractId', $request->toArray());

        return $this->resources->create($this->manager->update($warehouse, $data, $actor, $contractProvided));
    }
}
