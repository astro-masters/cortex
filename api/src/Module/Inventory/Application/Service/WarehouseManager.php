<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Cortex\Module\Inventory\Api\Dto\WarehouseRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseProductRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

readonly class WarehouseManager
{
    public function __construct(private EntityManagerInterface $entityManager, private WarehouseProductRepository $warehouseProducts, private ContractRepository $contracts, private WarehouseRepository $warehouses, private UserRepository $users)
    {
    }

    public function create(WarehouseRequest $data, User $actor): Warehouse
    {
        [$latitude, $longitude] = $this->coordinates($data);
        $contract = $this->requiredContract($data->contractId);
        $responsible = $this->requiredUser($data->responsibleUserId) ?? $actor;
        $warehouse = new Warehouse(trim($data->title), $this->nullable($data->description), trim($data->address), $latitude, $longitude, $actor, $contract, $responsible);
        $this->entityManager->persist($warehouse);
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new InventoryException('Склад с таким названием уже существует в договоре.', Response::HTTP_CONFLICT, 'warehouse_title_duplicate');
        }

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

    private function requiredContract(?string $id): Contract
    {
        if ($id === null) {
            throw new InventoryException('Выберите договор склада.', Response::HTTP_UNPROCESSABLE_ENTITY, 'contract_required');
        }
        return $this->contracts->findActive($id)
            ?? throw new InventoryException('Договор не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'contract_not_found');
    }

    private function requiredUser(?string $id): ?User
    {
        if ($id === null) {
            return null;
        }

        return $this->users->findById($id)
            ?? throw new InventoryException('Ответственный пользователь не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_responsible_not_found');
    }

    public function update(Warehouse $warehouse, WarehouseRequest $data, User $actor, bool $contractProvided): Warehouse
    {
        [$latitude, $longitude] = $this->coordinates($data);
        $selectedContract = $contractProvided ? $this->requiredContract($data->contractId) : null;
        $responsible = $this->requiredUser($data->responsibleUserId);
        if (!$contractProvided && $warehouse->getContract() === null) {
            throw new InventoryException('Выберите договор склада.', Response::HTTP_UNPROCESSABLE_ENTITY, 'contract_required');
        }

        try {
            return $this->entityManager->wrapInTransaction(function () use ($warehouse, $data, $actor, $latitude, $longitude, $contractProvided, $selectedContract, $responsible): Warehouse {
                $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
                $this->entityManager->refresh($warehouse);
                if ($warehouse->getDeletedAt() !== null) {
                    throw new InventoryException('Удалённый склад нельзя изменить.', Response::HTTP_CONFLICT, 'warehouse_unavailable');
                }
                $contract = $contractProvided ? $selectedContract : $warehouse->getContract();
                if ($contractProvided && $contract !== null && $this->warehouses->hasDocumentsWithOtherEstimate($warehouse, $contract)) {
                    throw new InventoryException('На складе есть документы со сметой другого договора.', Response::HTTP_CONFLICT, 'warehouse_estimate_contract_mismatch');
                }
                $warehouse->update(
                    trim($data->title),
                    $this->nullable($data->description),
                    trim($data->address),
                    $latitude,
                    $longitude,
                    $actor,
                    $contract,
                    $responsible ?? $warehouse->getUserResponsible(),
                );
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
