<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\WarehouseRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseProductRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

readonly class WarehouseManager
{
    public function __construct(private EntityManagerInterface $entityManager, private WarehouseProductRepository $warehouseProducts)
    {
    }

    public function create(WarehouseRequest $data, User $actor): Warehouse
    {
        [$latitude, $longitude] = $this->coordinates($data);
        $warehouse = new Warehouse(trim($data->title), $this->nullable($data->description), trim($data->address), $latitude, $longitude, $actor);
        $this->entityManager->persist($warehouse);
        $this->entityManager->flush();

        return $warehouse;
    }

    /** @return array{?string, ?string} */
    private function coordinates(WarehouseRequest $data): array
    {
        if (($data->latitude === null) !== ($data->longitude === null)) {
            throw new InventoryException('Укажите обе координаты или не указывайте ни одной.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_incomplete');
        }
        if ($data->latitude === null || $data->longitude === null) {
            return [null, null];
        }
        $latitude = $data->latitude;
        $longitude = $data->longitude;
        if (!$this->validCoordinate($latitude) || !$this->validCoordinate($longitude) || !is_numeric($latitude) || !is_numeric($longitude)
            || bccomp($latitude, '-90', 6) < 0 || bccomp($latitude, '90', 6) > 0
            || bccomp($longitude, '-180', 6) < 0 || bccomp($longitude, '180', 6) > 0) {
            throw new InventoryException(
                'Координаты склада вне допустимого диапазона или точности.', Response::HTTP_UNPROCESSABLE_ENTITY, 'coordinates_invalid'
            );
        }
        /** @var numeric-string $latitudeNumber */
        $latitudeNumber = $latitude;
        /** @var numeric-string $longitudeNumber */
        $longitudeNumber = $longitude;

        return [bcadd($latitudeNumber, '0', 6), bcadd($longitudeNumber, '0', 6)];
    }

    private function validCoordinate(string $value): bool
    {
        return preg_match('/^-?[0-9]{1,3}(?:\.[0-9]{1,6})?$/', $value) === 1;
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

    public function update(Warehouse $warehouse, WarehouseRequest $data, User $actor): Warehouse
    {
        [$latitude, $longitude] = $this->coordinates($data);

        try {
            return $this->entityManager->wrapInTransaction(function () use ($warehouse, $data, $actor, $latitude, $longitude): Warehouse {
                $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
                $this->entityManager->refresh($warehouse);
                if ($warehouse->getDeletedAt() !== null) {
                    throw new InventoryException('Удалённый склад нельзя изменить.', Response::HTTP_CONFLICT, 'warehouse_unavailable');
                }
                $warehouse->update(trim($data->title), $this->nullable($data->description), trim($data->address), $latitude, $longitude, $actor);
                $this->entityManager->flush();

                return $warehouse;
            });
        } catch (UniqueConstraintViolationException) {
            throw new InventoryException('Склад с таким названием уже существует в договоре.', Response::HTTP_CONFLICT, 'warehouse_title_duplicate');
        }
    }

    public function delete(Warehouse $warehouse, User $actor): void
    {
        $this->entityManager->wrapInTransaction(function () use ($warehouse, $actor): void {
            $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($warehouse);
            if ($this->warehouseProducts->hasNonZeroBalance($warehouse)) {
                throw new InventoryException('Склад с ненулевым остатком нельзя удалить.', Response::HTTP_CONFLICT, 'warehouse_has_stock');
            }
            $warehouse->delete($actor);
            $this->entityManager->flush();
        });
    }
}
