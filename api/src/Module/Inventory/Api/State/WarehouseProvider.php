<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Application\Service\WarehouseResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<object> */
final readonly class WarehouseProvider implements ProviderInterface
{
    public function __construct(
        private WarehouseRepository $warehouses,
        private WarehouseResourceFactory $resources,
        private WarehouseGridCollectionProvider $gridCollections,
        private WarehouseLegacyCollectionProvider $legacyCollections,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            if (!$request instanceof Request) {
                throw new \LogicException('Запрос коллекции складов недоступен.');
            }
            if (!$request->query->has('itemsPerPage')) {
                return $this->gridCollections->provide($request);
            }

            $filters = $context['filters'] ?? [];

            return $this->legacyCollections->provide(is_array($filters) ? $filters : []);
        }

        $id = $uriVariables['id'] ?? null;
        $warehouse = is_string($id) && CatalogId::isValid($id) ? $this->warehouses->findActive($id) : null;

        return $warehouse === null ? null : $this->resources->create($warehouse);
    }
}
