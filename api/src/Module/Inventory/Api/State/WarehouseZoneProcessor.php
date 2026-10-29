<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Inventory\Api\Dto\WarehouseZoneRequest;
use Cortex\Module\Inventory\Api\Resource\WarehouseZoneResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, WarehouseZoneResource> */
final readonly class WarehouseZoneProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $em, private WarehouseRepository $warehouses)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WarehouseZoneResource
    {
        if (!$data instanceof WarehouseZoneRequest) {
            throw new \LogicException('Некорректные данные зоны склада.');
        }
        $warehouse = CatalogId::isValid($data->warehouseId) ? $this->warehouses->findActive($data->warehouseId) : null;
        if ($warehouse === null) {
            throw new InventoryException('Склад не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_not_found');
        }
        $zone = new WarehouseZone(trim($data->code), trim($data->title), $warehouse);
        $this->em->persist($zone);
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new InventoryException('Зона с таким кодом уже существует.', Response::HTTP_CONFLICT, 'inventory_zone_code_conflict', $exception);
        }
        return new WarehouseZoneResource((string) $zone->getId(), $zone->getCode(), $zone->getTitle(), $warehouse->getId());
    }
}
