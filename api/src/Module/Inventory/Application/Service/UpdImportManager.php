<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\FileStorage\Application\Contract\StoredFileReaderInterface;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Api\Dto\UpdConfirmRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryDocumentResource;
use Cortex\Module\Inventory\Api\Resource\UpdPreviewResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class UpdImportManager
{
    public function __construct(private StoredFileService $files, private StoredFileReaderInterface $reader, private UpdParser $parser, private CatalogProductResolutionInterface $catalog, private MeasurementUnitRepository $units, private InventoryDocumentRepository $documents, private InventoryDocumentManager $documentManager, private InventoryDocumentResourceFactory $factory, private EntityManagerInterface $em) {}

    public function preview(string $fileId, User $actor, ?string $contractId = null): UpdPreviewResource
    {
        if (!Uuid::isValid($fileId)) {
            throw new InventoryException('Идентификатор файла некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'file_id_invalid');
        }
        $contract = $contractId !== null && Uuid::isValid($contractId) ? $this->em->find(Contract::class, Uuid::fromString($contractId)) : null;
        if ($contractId !== null && ($contract === null || $contract->getDeletedAt() !== null)) {
            throw new InventoryException('Договор не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'contract_not_found');
        }
        $id = Uuid::fromString($fileId);
        $file = $this->files->get($id);
        if (!$actor->hasPermission('file.view') && $file->getUploadedById() !== $actor->getId()) {
            throw new InventoryException('Нет доступа к файлу.', Response::HTTP_FORBIDDEN, 'file_access_denied');
        }
        $stream = $this->reader->openStream($id);
        try {
            $contents = stream_get_contents($stream, 20_000_001);
        } finally {
            fclose($stream);
        }
        if ($contents === false) {
            throw new InventoryException('Не удалось прочитать файл.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_invalid');
        }
        $parsed = $this->parser->parse($contents);
        $importedDocument = $contractId !== null ? $this->documents->findImportedSource($contractId, $parsed['number'], $parsed['externalId']) : null;
        if ($importedDocument !== null) {
            $parsed['warnings'][] = 'УПД с этим номером или идентификатором уже импортирован в рамках договора.';
        }
        foreach ($parsed['lines'] as &$line) {
            $unit = $line['unitCode'] !== '' ? $this->units->findByCode($line['unitCode']) : null;
            $id = $unit !== null && $unit->getDeletedAt() === null ? $unit->getId() : $this->catalog->resolveMetricId($line['sourceUnit']);
            $line['metricId'] = $id;
            $line['zoneId'] = null;
            $line['errors'] = $line['validationErrors'];
            if ($id === null) {
                $line['errors'][] = 'Неизвестная единица измерения.';
            }
        }
        unset($line);
        return new UpdPreviewResource($parsed['fileHash'], $parsed['externalId'], $parsed['number'], $parsed['date'], $parsed['seller'], $parsed['buyer'], $parsed['lines'], $parsed['warnings'], $importedDocument?->getNumber());
    }

    public function confirm(UpdConfirmRequest $request, User $actor): InventoryDocumentResource
    {
        $warehouse = CatalogId::isValid($request->warehouseId) ? $this->em->find(Warehouse::class, $request->warehouseId) : null;
        $contractId = $warehouse?->getContract()?->getId()->toRfc4122();
        if ($warehouse === null || $warehouse->getDeletedAt() !== null || $contractId === null) {
            throw new InventoryException('Выберите активный склад с договором.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_not_found');
        }
        $preview = $this->preview($request->fileId, $actor, $contractId);
        if (!hash_equals($preview->fileHash, $request->fileHash)) {
            throw new InventoryException('Файл изменился после предпросмотра.', Response::HTTP_CONFLICT, 'inventory_upd_file_changed');
        }
        $key = trim($request->requestKey);
        if ($key === '' || mb_strlen($key) > 100) {
            throw new InventoryException('Укажите корректный ключ запроса.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_request_key_invalid');
        }
        $units = $request->units;
        ksort($units);
        $zones = $request->zones;
        ksort($zones);
        $requestData = [$request->fileId, $request->fileHash, $request->warehouseId, $request->estimateVersionId, $units];
        if ($zones !== []) {
            $requestData[] = $zones;
        }
        $requestHash = hash('sha256', json_encode($requestData, JSON_THROW_ON_ERROR));
        return $this->em->wrapInTransaction(function () use ($request, $actor, $preview, $units, $zones, $requestHash, $key, $contractId): InventoryDocumentResource {
            $this->documents->lockRequestKey($key);
            $existing = $this->documents->findByRequestKey($key);
            if ($existing !== null) {
                if ($existing->getImportRequestHash() !== $requestHash) {
                    throw new InventoryException('Ключ запроса уже использован с другими данными.', Response::HTTP_CONFLICT, 'inventory_request_key_conflict');
                }
                return $this->factory->create($existing);
            }
            $this->documents->lockRequestKey('inventory-upd-contract:'.$contractId);
            if ($this->documents->findImportedSource($contractId, $preview->number, $preview->externalId) !== null) {
                throw new InventoryException('УПД с этим номером или идентификатором уже импортирован в рамках договора.', Response::HTTP_CONFLICT, 'inventory_upd_already_imported');
            }
            $resolved = [];
            foreach ($preview->lines as $line) {
                if ($line['validationErrors'] !== []) {
                    throw new InventoryException('Исправьте ошибки строки '.$line['sourceLineNumber'].' в исходном УПД.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_line_invalid');
                }
                $id = $units[$line['sourceLineNumber']] ?? $line['metricId'];
                $unit = is_string($id) && CatalogId::isValid($id) ? $this->units->findActive($id) : null;
                if ($unit === null) {
                    throw new InventoryException('Выберите единицу для строки '.$line['sourceLineNumber'].'.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_unit_unknown');
                }
                $this->em->refresh($unit, LockMode::PESSIMISTIC_WRITE);
                if ($unit->getDeletedAt() !== null) {
                    throw new InventoryException('Единица строки '.$line['sourceLineNumber'].' удалена.', Response::HTTP_CONFLICT, 'inventory_upd_unit_unknown');
                }
                $zoneId = $zones[$line['sourceLineNumber']] ?? null;
                $zone = $zoneId === null ? null : (CatalogId::isValid($zoneId) ? $this->em->find(WarehouseZone::class, $zoneId) : null);
                if ($zoneId !== null && ($zone === null || $zone->getWarehouse()?->getId() !== $request->warehouseId)) {
                    throw new InventoryException('Зона строки '.$line['sourceLineNumber'].' не найдена.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_zone_not_found');
                }
                $resolved[] = [$line, $unit, $zone];
            }
            $document = $this->documentManager->create(new InventoryDocumentRequest($request->warehouseId, $preview->number, $preview->date, $request->fileId, $key, $request->estimateVersionId), $actor);
            $document->setImportSource($preview->externalId, $preview->number, $preview->fileHash, $requestHash);
            foreach ($resolved as $index => [$source, $unit, $zone]) {
                $line = new InventoryDocumentLine($document, $index + 1, null, $source['quantity'], $unit, $source['title']);
                $line->setZone($zone);
                $line->setSourceData($source['sourceLineNumber'], $source['title'], $source['sourceUnit'], $source['quantity'], $source['price'], $source['vat']);
                $this->em->persist($line);
            }
            $this->em->flush();
            return $this->factory->create($document);
        });
    }
}
