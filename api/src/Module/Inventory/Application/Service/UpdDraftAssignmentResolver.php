<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Cortex\Module\Project\Domain\Entity\Contract;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class UpdDraftAssignmentResolver
{
    public function __construct(
        private EntityManagerInterface $em,
        private EstimateRepository $estimates,
        private EstimateVersionRepository $versions,
        private MeasurementUnitRepository $units,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $lines
     * @param array<string, array{contractId: ?string, warehouseId: ?string, zoneId: ?string, estimatePositionId: ?string, metricId: ?string}> $assignments
     * @return array{
     *     groups: array<string, list<array{array<string, mixed>, MeasurementUnit, ?WarehouseZone, EstimatePosition}>>,
     *     contracts: array<string, array{Contract, EstimateVersion}>
     * }
     */
    public function resolve(array $lines, array $assignments): array
    {
        $groups = [];
        $contracts = [];
        foreach ($lines as $line) {
            $number = $line['sourceLineNumber'];
            $assignment = $assignments[$number] ?? null;
            if ($assignment === null || $assignment['contractId'] === null || $assignment['warehouseId'] === null || $assignment['estimatePositionId'] === null || $assignment['metricId'] === null || $line['validationErrors'] !== []) {
                throw new InventoryException('Заполните договор, склад, строку сметы и единицу для каждой позиции.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_assignment_incomplete');
            }
            $contract = Uuid::isValid($assignment['contractId']) ? $this->em->find(Contract::class, Uuid::fromString($assignment['contractId'])) : null;
            $warehouse = CatalogId::isValid($assignment['warehouseId']) ? $this->em->find(Warehouse::class, $assignment['warehouseId']) : null;
            if ($contract === null || $contract->getDeletedAt() !== null || $warehouse === null || $warehouse->getDeletedAt() !== null || !$warehouse->getContract()?->getId()->equals($contract->getId())) {
                throw new InventoryException('Договор и склад строки '.$number.' не совпадают.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_warehouse_contract_mismatch');
            }
            $estimate = $this->estimates->findByContract($contract);
            $version = $estimate !== null ? $this->versions->findLatest($estimate) : null;
            $position = CatalogId::isValid($assignment['estimatePositionId']) ? $this->em->find(EstimatePosition::class, $assignment['estimatePositionId']) : null;
            if ($version === null || $position === null || $position->getType() !== EstimateImportRowType::Material || !$position->getVersion()->getId()->equals($version->getId())) {
                throw new InventoryException('Строка '.$number.' должна ссылаться на материал последней версии сметы договора.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_estimate_position_invalid');
            }
            $unit = CatalogId::isValid($assignment['metricId']) ? $this->units->findActive($assignment['metricId']) : null;
            if ($unit === null) {
                throw new InventoryException('Единица строки '.$number.' недоступна.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_unit_unknown');
            }
            $zone = $assignment['zoneId'] !== null && CatalogId::isValid($assignment['zoneId']) ? $this->em->find(WarehouseZone::class, $assignment['zoneId']) : null;
            if ($assignment['zoneId'] !== null && ($zone === null || $zone->getWarehouse()?->getId() !== $warehouse->getId())) {
                throw new InventoryException('Зона строки '.$number.' не относится к складу.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_zone_not_found');
            }
            $warehouseId = $warehouse->getId();
            if ($warehouseId === null) {
                throw new InventoryException('Склад не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_not_found');
            }
            $groups[$warehouseId][] = [$line, $unit, $zone, $position];
            $contracts[$warehouseId] = [$contract, $version];
        }
        if ($groups === []) {
            throw new InventoryException('В УПД нет товарных строк.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_empty');
        }

        return ['groups' => $groups, 'contracts' => $contracts];
    }
}
