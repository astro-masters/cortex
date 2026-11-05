<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Api\Resource\UpdDraftResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Inventory\Domain\Entity\UpdReceiptDraft;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Cortex\Module\Project\Domain\Entity\Contract;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class UpdDraftManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private UpdImportManager $imports,
        private InventoryDocumentManager $documents,
        private InventoryDocumentPostingManager $posting,
        private InventoryDocumentRepository $documentRepository,
        private EstimateRepository $estimates,
        private EstimateVersionRepository $versions,
        private MeasurementUnitRepository $units,
    ) {
    }

    public function create(string $fileId, User $actor): UpdDraftResource
    {
        $preview = $this->imports->preview($fileId, $actor);
        $draft = new UpdReceiptDraft($fileId, $preview->fileHash, $actor->getId()->toRfc4122());
        $this->em->persist($draft);
        $this->em->flush();
        return new UpdDraftResource($draft->getId(), $fileId, $preview->fileHash, get_object_vars($preview), [], []);
    }

    public function get(string $id, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
    }

    /** @param array<string, mixed> $assignments */
    public function save(string $id, array $assignments, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        if ($draft->getDocumentIds() !== []) {
            throw new InventoryException('Проведённый импорт изменить нельзя.', Response::HTTP_CONFLICT, 'inventory_upd_draft_posted');
        }
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        $numbers = array_column($preview->lines, 'sourceLineNumber');
        $normalized = [];
        foreach ($assignments as $number => $item) {
            if (!in_array((string) $number, $numbers, true) || !is_array($item)) {
                throw new InventoryException('Строка УПД не найдена.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_line_invalid');
            }
            $entry = ['contractId' => null, 'warehouseId' => null, 'zoneId' => null, 'estimatePositionId' => null, 'metricId' => null];
            foreach (['contractId', 'warehouseId', 'zoneId', 'estimatePositionId', 'metricId'] as $field) {
                $value = $item[$field] ?? null;
                if ($value !== null && (!is_string($value) || trim($value) === '')) {
                    throw new InventoryException('Некорректное назначение строки УПД.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_assignment_invalid');
                }
                $entry[$field] = $value;
            }
            $normalized[(string) $number] = $entry;
        }
        return $this->em->wrapInTransaction(function () use ($draft, $normalized, $preview): UpdDraftResource {
            $this->em->refresh($draft, LockMode::PESSIMISTIC_WRITE);
            if ($draft->getDocumentIds() !== []) {
                throw new InventoryException('Проведённый импорт изменить нельзя.', Response::HTTP_CONFLICT, 'inventory_upd_draft_posted');
            }
            $draft->setAssignments($normalized);
            $this->em->flush();
            return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $normalized, []);
        });
    }

    public function post(string $id, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        if ($draft->getDocumentIds() !== []) {
            return new UpdDraftResource($id, $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
        }
        $groups = [];
        $contracts = [];
        foreach ($preview->lines as $line) {
            $number = $line['sourceLineNumber'];
            $assignment = $draft->getAssignments()[$number] ?? null;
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
        return $this->em->wrapInTransaction(function () use ($draft, $actor, $preview, $groups, $contracts): UpdDraftResource {
            $this->em->refresh($draft, LockMode::PESSIMISTIC_WRITE);
            if ($draft->getDocumentIds() !== []) {
                return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
            }
            $contractIds = [];
            foreach ($contracts as [$contract]) {
                $contractIds[$contract->getId()->toRfc4122()] = true;
            }
            ksort($contractIds);
            foreach (array_keys($contractIds) as $contractId) {
                $this->documentRepository->lockRequestKey('inventory-upd-contract:'.$contractId);
                if ($this->documentRepository->findImportedSource($contractId, $preview->number, $preview->externalId) !== null) {
                    throw new InventoryException('УПД уже импортирован по одному из выбранных договоров.', Response::HTTP_CONFLICT, 'inventory_upd_already_imported');
                }
            }
            $ids = [];
            foreach ($groups as $warehouseId => $lines) {
                [, $version] = $contracts[$warehouseId];
                $key = 'upd-draft-'.$draft->getId().'-'.$warehouseId;
                $document = $this->documents->create(new InventoryDocumentRequest((string) $warehouseId, $preview->number, $preview->date, $draft->getFileId(), $key, $version->getId()->toRfc4122()), $actor);
                $document->setImportSource($preview->externalId, $preview->number, $preview->fileHash, hash('sha256', $key));
                foreach ($lines as $index => [$source, $unit, $zone, $position]) {
                    $line = new InventoryDocumentLine($document, $index + 1, null, $source['quantity'], $unit, $source['title']);
                    $line->setZone($zone);
                    $line->setEstimatePosition($position);
                    $line->setSourceData($source['sourceLineNumber'], $source['title'], $source['sourceUnit'], $source['quantity'], $source['price'], $source['vat']);
                    $this->em->persist($line);
                }
                $this->em->flush();
                $this->posting->post($document, $actor);
                $ids[] = (string) $document->getId();
            }
            $draft->setDocumentIds($ids);
            $this->em->flush();
            return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $ids);
        });
    }

    private function find(string $id, User $actor): UpdReceiptDraft
    {
        $draft = Uuid::isValid($id) ? $this->em->find(UpdReceiptDraft::class, Uuid::fromString($id)) : null;
        if ($draft === null) {
            throw new InventoryException('Черновик импорта не найден.', Response::HTTP_NOT_FOUND, 'inventory_upd_draft_not_found');
        }
        if ($draft->getCreatedById() !== $actor->getId()->toRfc4122() && !$actor->hasPermission('inventory.view')) {
            throw new InventoryException('Нет доступа к черновику.', Response::HTTP_FORBIDDEN, 'inventory_upd_draft_forbidden');
        }
        return $draft;
    }

    private function verifyHash(UpdReceiptDraft $draft, string $hash): void
    {
        if (!hash_equals($draft->getFileHash(), $hash)) {
            throw new InventoryException('Файл изменился после создания черновика.', Response::HTTP_CONFLICT, 'inventory_upd_file_changed');
        }
    }
}
