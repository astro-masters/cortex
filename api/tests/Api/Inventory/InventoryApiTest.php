<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Inventory;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Tests\Traits\CountsSqlQueries;

final class InventoryApiTest extends IdentityApiTestCase
{
    use CountsSqlQueries;

    public function testInventoryDocumentLinesDoNotAddQueriesForEachLine(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $contract = $this->createWarehouseContract($actor);
        $warehouseId = $this->post('/warehouses', [
            'title' => 'SQL склад '.bin2hex(random_bytes(3)),
            'address' => 'Москва',
            'contractId' => $contract->getId()->toRfc4122(),
        ], $this->csrfHeaders())->toArray()['id'];

        $documentIds = [];
        foreach ([1, 20] as $lineCount) {
            $documentId = $this->post('/inventory-documents', [
                'warehouseId' => $warehouseId,
                'number' => 'SQL '.$lineCount,
                'documentDate' => '2026-12-01',
            ], $this->csrfHeaders())->toArray()['id'];
            for ($index = 0; $index < $lineCount; ++$index) {
                [$unitId] = $this->createProduct($actor);
                self::assertCreated($this->post('/inventory-documents/'.$documentId.'/lines', [
                    'title' => 'Строка '.$index,
                    'metricId' => $unitId,
                    'quantity' => '1',
                ], $this->csrfHeaders()));
            }
            $documentIds[$lineCount] = $documentId;
        }

        $single = $this->countQueriesForGet('/inventory-documents/'.$documentIds[1].'/lines');
        $collection = $this->countQueriesForGet('/inventory-documents/'.$documentIds[20].'/lines');
        self::assertLessThanOrEqual($single + 2, $collection);
        self::assertCount(20, $this->get('/inventory-documents/'.$documentIds[20].'/lines')->toArray());
    }

    public function testInventoryDocumentCollectionDoesNotAddQueriesForEachSourceFile(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $contract = $this->createWarehouseContract($actor);
        $warehouseId = $this->post('/warehouses', [
            'title' => 'SQL документы '.bin2hex(random_bytes(3)),
            'address' => 'Москва',
            'contractId' => $contract->getId()->toRfc4122(),
        ], $this->csrfHeaders())->toArray()['id'];
        $objectKeys = [];

        try {
            foreach ([1, 20] as $documentCount) {
                for ($index = 0; $index < $documentCount; ++$index) {
                    $content = 'Источник '.$documentCount.' '.$index;
                    $stream = fopen('php://temp', 'w+b');
                    self::assertIsResource($stream);
                    fwrite($stream, $content);
                    rewind($stream);
                    $file = $this->service(StoredFileService::class)->store(
                        'Источник '.$index.'.xml',
                        'application/xml',
                        strlen($content),
                        hash('sha256', $content),
                        $actor->getId(),
                        $stream,
                    );
                    fclose($stream);
                    $objectKeys[] = $file->getObjectKey();
                    self::assertCreated($this->post('/inventory-documents', [
                        'warehouseId' => $warehouseId,
                        'number' => 'SQL-'.$documentCount.'-'.$index,
                        'documentDate' => '2026-12-01',
                        'sourceFileId' => $file->getId()->toRfc4122(),
                    ], $this->csrfHeaders()));
                }
            }

            $single = $this->countQueriesForGet('/inventory-documents?number=SQL-1&page=1&itemsPerPage=1');
            $collection = $this->countQueriesForGet('/inventory-documents?number=SQL-20&page=1&itemsPerPage=20');
            self::assertLessThanOrEqual($single + 2, $collection);
            self::assertCount(20, $this->get('/inventory-documents?number=SQL-20&page=1&itemsPerPage=20')->toArray()['collection']);
        } finally {
            foreach ($objectKeys as $objectKey) {
                $this->service(ObjectStorageInterface::class)->delete($objectKey);
            }
        }
    }

    public function testUpdDraftDistributesRowsBetweenContractsAndUsesLatestEstimates(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId] = $this->createProduct($actor);
        $actor = $this->em()->find(User::class, $actor->getId());
        self::assertInstanceOf(User::class, $actor);
        $targets = [];
        foreach (['Первый', 'Второй'] as $name) {
            $contract = $this->createWarehouseContract($actor);
            $managedActor = $this->em()->getReference(User::class, $actor->getId());
            $estimate = new Estimate('Смета '.$name);
            $estimate->assignTo($contract);
            $import = new EstimateImport($estimate, Uuid::v7(), str_repeat('a', 64), 'Смета', $managedActor);
            $import->assignTask(Uuid::v7());
            $version = new EstimateVersion($estimate, $import, 1);
            $row = new EstimateImportRow($import, null, 1, 1, EstimateImportRowType::Material, 'М-'.$name, 'Материал '.$name, 'шт', '2', null, null, null, null, null, null);
            $position = new EstimatePosition($version, null, $row);
            foreach ([$estimate, $import, $version, $position] as $entity) {
                $this->em()->persist($entity);
            }
            $this->em()->flush();
            $warehouse = $this->post('/warehouses', ['title' => 'Склад '.$name, 'address' => 'Москва', 'contractId' => $contract->getId()->toRfc4122()], $this->csrfHeaders());
            self::assertCreated($warehouse);
            $targets[] = ['contract' => $contract->getId()->toRfc4122(), 'warehouse' => $warehouse->toArray()['id'], 'position' => (string) $position->getId()];
        }
        $identifier = 'UPD-DRAFT-'.bin2hex(random_bytes(5));
        $xml = '<?xml version="1.0" encoding="UTF-8"?><Файл ИдФайл="'.$identifier.'" ВерсФорм="5.03"><Документ Функция="СЧФДОП"><СвСчФакт НомерДок="'.$identifier.'" ДатаДок="26.02.2026"><СвПрод><ИдСв><СвЮЛУч НаимОрг="Продавец"/></ИдСв></СвПрод><СвПокуп><ИдСв><СвЮЛУч НаимОрг="Покупатель"/></ИдСв></СвПокуп></СвСчФакт><ТаблСчФакт><СведТов НомСтр="1" НаимТов="Тестовый кабель '.$identifier.'" НаимЕдИзм="шт" КолТов="2"/><СведТов НомСтр="2" НаимТов="Тестовый крепёж '.$identifier.'" НаимЕдИзм="шт" КолТов="3"/></ТаблСчФакт></Документ></Файл>';
        $path = tempnam(sys_get_temp_dir(), 'upd-draft-');
        self::assertIsString($path);
        file_put_contents($path, $xml);
        try {
            $upload = $this->client->request('POST', '/files', ['headers' => $this->csrfHeaders(), 'extra' => ['files' => ['file' => new UploadedFile($path, 'draft.xml', 'application/xml', test: true)]]]);
            self::assertCreated($upload);
            $draft = $this->post('/inventory-upd-drafts', ['fileId' => $upload->toArray()['id']], $this->csrfHeaders());
            self::assertCreated($draft);
            $id = $draft->toArray()['id'];
            self::assertCount(2, $draft->toArray()['preview']['lines']);
            self::assertUnprocessable($this->post('/inventory-upd-drafts/'.$id.'/post', [], $this->csrfHeaders()));
            $assignments = [];
            foreach ($targets as $index => $target) {
                $assignments[(string) ($index + 1)] = ['contractId' => $target['contract'], 'warehouseId' => $target['warehouse'], 'zoneId' => null, 'estimatePositionId' => $target['position'], 'metricId' => $unitId];
            }
            self::assertOk($this->put('/inventory-upd-drafts/'.$id, ['assignments' => $assignments], $this->csrfHeaders()));
            self::assertCount(2, $this->get('/inventory-upd-drafts/'.$id)->toArray()['assignments']);
            $posted = $this->post('/inventory-upd-drafts/'.$id.'/post', [], $this->csrfHeaders());
            self::assertCreated($posted);
            $ids = $posted->toArray()['documentIds'];
            self::assertCount(2, $ids);
            foreach ($ids as $index => $documentId) {
                $document = $this->get('/inventory-documents/'.$documentId)->toArray();
                self::assertSame('posted', $document['status']);
                self::assertSame($targets[$index]['warehouse'], $document['warehouseId']);
                $lines = $this->get('/inventory-documents/'.$documentId.'/lines')->toArray();
                $lines = $lines['hydra:member'] ?? $lines;
                self::assertCount(1, $lines);
                self::assertSame($targets[$index]['position'], $lines[0]['estimatePositionId']);
            }
            self::assertSame($ids, $this->post('/inventory-upd-drafts/'.$id.'/post', [], $this->csrfHeaders())->toArray()['documentIds']);
        } finally {
            unlink($path);
        }
    }

    public function testUpdDraftPostRejectsIncompleteAssignmentsWithStableError(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $identifier = 'UPD-INCOMPLETE-'.bin2hex(random_bytes(4));
        $xml = '<?xml version="1.0" encoding="UTF-8"?><Файл ИдФайл="'.$identifier.'" ВерсФорм="5.03"><Документ Функция="СЧФДОП"><СвСчФакт НомерДок="'.$identifier.'" ДатаДок="26.02.2026"><СвПрод><ИдСв><СвЮЛУч НаимОрг="Продавец"/></ИдСв></СвПрод><СвПокуп><ИдСв><СвЮЛУч НаимОрг="Покупатель"/></ИдСв></СвПокуп></СвСчФакт><ТаблСчФакт><СведТов НомСтр="1" НаимТов="Тестовый кабель" НаимЕдИзм="шт" КолТов="2"/></ТаблСчФакт></Документ></Файл>';
        $path = tempnam(sys_get_temp_dir(), 'upd-incomplete-');
        self::assertIsString($path);
        file_put_contents($path, $xml);

        try {
            $upload = $this->client->request('POST', '/files', ['headers' => $this->csrfHeaders(), 'extra' => ['files' => ['file' => new UploadedFile($path, 'incomplete.xml', 'application/xml', test: true)]]]);
            self::assertCreated($upload);
            $draft = $this->post('/inventory-upd-drafts', ['fileId' => $upload->toArray()['id']], $this->csrfHeaders());
            self::assertCreated($draft);

            $response = $this->post('/inventory-upd-drafts/'.$draft->toArray()['id'].'/post', [], $this->csrfHeaders());
            self::assertUnprocessable($response);
            self::assertSame('inventory_upd_assignment_incomplete', $response->toArray(false)['type']);
        } finally {
            unlink($path);
        }
    }

    public function testInventoryTransferAcceptsNumericQuantityAndMovesPartialBalance(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [, $productId] = $this->createProduct($actor);
        $contract = $this->createWarehouseContract($actor);
        $contractId = $contract->getId()->toRfc4122();
        $source = $this->post('/warehouses', ['title' => 'Источник '.bin2hex(random_bytes(3)), 'address' => 'Москва', 'contractId' => $contractId], $this->csrfHeaders());
        $destination = $this->post('/warehouses', ['title' => 'Назначение '.bin2hex(random_bytes(3)), 'address' => 'Тула', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertCreated($source);
        self::assertCreated($destination);

        $document = $this->post('/inventory-documents', ['warehouseId' => $source->toArray()['id'], 'number' => 'Перемещение тест', 'documentDate' => '2026-11-05'], $this->csrfHeaders());
        self::assertCreated($document);
        $line = $this->post('/inventory-documents/'.$document->toArray()['id'].'/lines', ['productId' => $productId, 'quantity' => '150'], $this->csrfHeaders());
        self::assertCreated($line);
        self::assertCreated($this->post('/inventory-documents/'.$document->toArray()['id'].'/post', [], $this->csrfHeaders()));

        $transfer = $this->post('/inventory-transfers', [
            'productId' => $productId,
            'sourceWarehouseId' => $source->toArray()['id'],
            'destinationWarehouseId' => $destination->toArray()['id'],
            'quantity' => 100,
        ], $this->csrfHeaders());
        self::assertCreated($transfer);
        self::assertSame('100', $transfer->toArray()['quantity']);

        $balances = $this->get('/products/'.$productId.'/inventory-balances')->toArray();
        $balances = $balances['hydra:member'] ?? $balances;
        $quantities = array_column($balances, 'quantity', 'warehouseId');
        self::assertSame('50.0000', $quantities[$source->toArray()['id']]);
        self::assertSame('100.0000', $quantities[$destination->toArray()['id']]);

        $history = $this->get('/products/'.$productId.'/inventory-movements')->toArray();
        $history = $history['hydra:member'] ?? $history;
        $movement = array_values(array_filter($history, static fn(array $item): bool => $item['documentType'] === 'transfer'))[0];
        self::assertSame('100.0000', $movement['quantityDelta']);
        self::assertSame($actor->getFio(), $movement['actorName']);
        self::assertSame($destination->toArray()['title'], $movement['destinationWarehouseTitle']);
        self::assertNotEmpty($movement['createdAt']);
    }

    public function testDraftListFiltersWarehouseAndOrdersByCreation(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $contract = $this->createWarehouseContract($actor);
        $warehouse = $this->post('/warehouses', ['title' => 'Склад черновиков', 'address' => 'Москва', 'contractId' => $contract->getId()->toRfc4122()], $this->csrfHeaders())->toArray()['id'];
        $otherWarehouse = $this->post('/warehouses', ['title' => 'Другой склад', 'address' => 'Москва', 'contractId' => $contract->getId()->toRfc4122()], $this->csrfHeaders())->toArray()['id'];
        $old = $this->post('/inventory-documents', ['warehouseId' => $warehouse, 'number' => 'Первый', 'documentDate' => '2030-01-01'], $this->csrfHeaders());
        $latest = $this->post('/inventory-documents', ['warehouseId' => $warehouse, 'number' => 'Последний', 'documentDate' => '2020-01-01'], $this->csrfHeaders());
        $other = $this->post('/inventory-documents', ['warehouseId' => $otherWarehouse, 'number' => 'Другой', 'documentDate' => '2035-01-01'], $this->csrfHeaders());
        self::assertCreated($old);
        self::assertCreated($latest);
        self::assertCreated($other);

        $response = $this->get('/inventory-documents?warehouseId='.$warehouse.'&status=draft&type=receipt&sort=createdAt&page=1&itemsPerPage=1');
        self::assertOk($response);
        $data = $response->toArray();
        self::assertSame(2, $data['meta']['total']);
        self::assertSame($latest->toArray()['id'], $data['collection'][0]['id']);
        self::assertStatus($this->get('/inventory-documents?warehouseId=invalid'), 400);
    }

    public function testBulkEstimateAssignmentValidatesAllLinesAndVersion(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId] = $this->createProduct($actor);
        $actor = $this->em()->find(User::class, $actor->getId());
        self::assertInstanceOf(User::class, $actor);
        $estimate = new Estimate('Смета');
        $estimate->assignTo($this->createWarehouseContract($actor));
        $import = new EstimateImport($estimate, Uuid::v7(), str_repeat('a', 64), 'Смета', $actor);
        $version = new EstimateVersion($estimate, $import, 1);
        $row = new EstimateImportRow($import, null, 1, 1, EstimateImportRowType::Material, 'М-1', 'Материал', 'шт', '1', null, null, null, null, null, null);
        $position = new EstimatePosition($version, null, $row);
        $foreignImport = new EstimateImport($estimate, Uuid::v7(), str_repeat('b', 64), 'Смета', $actor);
        $import->assignTask(Uuid::v7());
        $foreignImport->assignTask(Uuid::v7());
        $foreignVersion = new EstimateVersion($estimate, $foreignImport, 2);
        $foreignPosition = new EstimatePosition($foreignVersion, null, $row);
        foreach ([$estimate, $import, $version, $position, $foreignImport, $foreignVersion, $foreignPosition] as $entity) $this->em()->persist($entity);
        $this->em()->flush();
        $warehouse = $this->post('/warehouses', ['title' => 'Склад сметы', 'address' => 'Москва', 'contractId' => $estimate->getContract()?->getId()->toRfc4122()], $this->csrfHeaders());
        $document = $this->post('/inventory-documents', ['warehouseId' => $warehouse->toArray()['id'], 'number' => 'С-1', 'documentDate' => '2026-10-14', 'estimateVersionId' => $version->getId()->toRfc4122()], $this->csrfHeaders());
        self::assertCreated($document);
        $id = $document->toArray()['id'];
        $ids = [];
        for ($i = 0; $i < 15; ++$i) {
            $line = $this->post('/inventory-documents/'.$id.'/lines', ['title' => 'Материал '.$i, 'metricId' => $unitId, 'quantity' => '1'], $this->csrfHeaders());
            self::assertCreated($line);
            $ids[] = $line->toArray()['id'];
        }
        $url = '/inventory-documents/'.$id.'/lines/estimate-position';
        self::assertCreated($this->post($url, ['lineIds' => $ids, 'estimatePositionId' => (string) $position->getId()], $this->csrfHeaders()));
        self::assertUnprocessable($this->post($url, ['lineIds' => $ids, 'estimatePositionId' => (string) $foreignPosition->getId()], $this->csrfHeaders()));
        self::assertNotFound($this->post($url, ['lineIds' => [$ids[0], '999999999'], 'estimatePositionId' => null], $this->csrfHeaders()));
        $lines = $this->get('/inventory-documents/'.$id.'/lines')->toArray();
        $lines = $lines['hydra:member'] ?? $lines;
        self::assertCount(15, $lines);
        foreach ($lines as $line) self::assertSame((string) $position->getId(), $line['estimatePositionId']);
        $changed = $this->put('/inventory-documents/'.$id, ['warehouseId' => $warehouse->toArray()['id'], 'number' => 'С-1', 'documentDate' => '2026-10-14', 'estimateVersionId' => $foreignVersion->getId()->toRfc4122()], $this->csrfHeaders());
        self::assertOk($changed);
        $lines = $this->get('/inventory-documents/'.$id.'/lines')->toArray();
        $lines = $lines['hydra:member'] ?? $lines;
        foreach ($lines as $line) self::assertNull($line['estimatePositionId'] ?? null);
    }

    public function testUpdPreviewAndIdempotentConfirmation(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId] = $this->createProduct($actor);
        $contractId = $this->createWarehouseContract($actor)->getId()->toRfc4122();
        $warehouse = $this->post('/warehouses', ['title' => 'Склад УПД', 'address' => 'Москва', 'contractId' => $contractId], $this->csrfHeaders());
        $zone = $this->post('/warehouse-zones', ['warehouseId' => $warehouse->toArray()['id'], 'code' => 'UPD-'.bin2hex(random_bytes(4)), 'title' => 'Сектор УПД'], $this->csrfHeaders());
        self::assertCreated($zone);
        $sameContractWarehouse = $this->post('/warehouses', ['title' => 'Второй склад договора', 'address' => 'Москва', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertCreated($sameContractWarehouse);
        $otherContractId = $this->createWarehouseContract($actor)->getId()->toRfc4122();
        $otherWarehouse = $this->post('/warehouses', ['title' => 'Склад другого договора', 'address' => 'Москва', 'contractId' => $otherContractId], $this->csrfHeaders());
        self::assertCreated($otherWarehouse);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><Файл ИдФайл="UPD-1" ВерсФорм="5.03"><Документ Функция="СЧФДОП"><СвСчФакт НомерДок="123" ДатаДок="26.02.2026"><СвПрод><ИдСв><СвЮЛУч НаимОрг="Продавец"/></ИдСв></СвПрод><СвПокуп><ИдСв><СвЮЛУч НаимОрг="Покупатель"/></ИдСв></СвПокуп></СвСчФакт><ТаблСчФакт><СведТов НомСтр="1" НаимТов="Кабель" НаимЕдИзм="неизвестная единица" КолТов="2"/></ТаблСчФакт></Документ></Файл>';
        $path = tempnam(sys_get_temp_dir(), 'upd-api-');
        self::assertIsString($path);
        file_put_contents($path, $xml);
        try {
            $upload = $this->client->request('POST', '/files', ['headers' => $this->csrfHeaders(), 'extra' => ['files' => ['file' => new UploadedFile($path, 'upd.xml', 'application/xml', test: true)]]]);
            self::assertCreated($upload);
            $fileId = $upload->toArray()['id'];
            $preview = $this->post('/inventory-receipt-imports/preview', ['fileId' => $fileId, 'contractId' => $contractId], $this->csrfHeaders());
            self::assertCreated($preview);
            $data = $preview->toArray();
            self::assertSame('123', $data['number']);
            self::assertNotEmpty($data['lines'][0]['errors']);
            $payload = ['fileId' => $fileId, 'fileHash' => $data['fileHash'], 'warehouseId' => $warehouse->toArray()['id'], 'requestKey' => 'upd-'.bin2hex(random_bytes(8)), 'units' => ['1' => $unitId], 'zones' => ['1' => $zone->toArray()['id']]];
            $missingUnit = $payload;
            $missingUnit['units'] = [];
            self::assertUnprocessable($this->post('/inventory-receipt-imports/confirm', $missingUnit, $this->csrfHeaders()));
            $wrongHash = $payload;
            $wrongHash['fileHash'] = str_repeat('a', 64);
            self::assertStatus($this->post('/inventory-receipt-imports/confirm', $wrongHash, $this->csrfHeaders()), 409);
            $confirmed = $this->post('/inventory-receipt-imports/confirm', $payload, $this->csrfHeaders());
            self::assertCreated($confirmed);
            self::assertSame('draft', $confirmed->toArray()['status']);
            $replaceSource = $this->put('/inventory-documents/'.$confirmed->toArray()['id'], ['warehouseId' => $warehouse->toArray()['id'], 'number' => '123', 'documentDate' => '2026-02-26'], $this->csrfHeaders());
            self::assertStatus($replaceSource, 409);
            $again = $this->post('/inventory-receipt-imports/confirm', $payload, $this->csrfHeaders());
            self::assertCreated($again);
            self::assertSame($confirmed->toArray()['id'], $again->toArray()['id']);
            $duplicatePreview = $this->post('/inventory-receipt-imports/preview', ['fileId' => $fileId, 'contractId' => $contractId], $this->csrfHeaders());
            self::assertCreated($duplicatePreview);
            self::assertSame('123', $duplicatePreview->toArray()['importedDocumentNumber']);
            $duplicate = $payload;
            $duplicate['requestKey'] = 'upd-duplicate-'.bin2hex(random_bytes(8));
            $duplicateResponse = $this->post('/inventory-receipt-imports/confirm', $duplicate, $this->csrfHeaders());
            self::assertStatus($duplicateResponse, 409);
            self::assertSame('inventory_upd_already_imported', $duplicateResponse->toArray(false)['type']);
            $otherPreview = $this->post('/inventory-receipt-imports/preview', ['fileId' => $fileId, 'contractId' => $otherContractId], $this->csrfHeaders());
            self::assertCreated($otherPreview);
            self::assertNull($otherPreview->toArray()['importedDocumentNumber']);
            $otherPayload = $payload;
            $otherPayload['requestKey'] = 'upd-other-'.bin2hex(random_bytes(8));
            $otherPayload['warehouseId'] = $otherWarehouse->toArray()['id'];
            $otherPayload['zones'] = [];
            self::assertCreated($this->post('/inventory-receipt-imports/confirm', $otherPayload, $this->csrfHeaders()));

            file_put_contents($path, str_replace('UPD-1', 'UPD-2', $xml));
            $newUpload = $this->client->request('POST', '/files', ['headers' => $this->csrfHeaders(), 'extra' => ['files' => ['file' => new UploadedFile($path, 'upd2.xml', 'application/xml', test: true)]]]);
            self::assertCreated($newUpload);
            $numberPreview = $this->post('/inventory-receipt-imports/preview', ['fileId' => $newUpload->toArray()['id'], 'contractId' => $contractId], $this->csrfHeaders());
            self::assertCreated($numberPreview);
            self::assertSame('123', $numberPreview->toArray()['importedDocumentNumber']);
            $numberPayload = $payload;
            $numberPayload['fileId'] = $newUpload->toArray()['id'];
            $numberPayload['fileHash'] = $numberPreview->toArray()['fileHash'];
            $numberPayload['requestKey'] = 'upd-number-'.bin2hex(random_bytes(8));
            self::assertStatus($this->post('/inventory-receipt-imports/confirm', $numberPayload, $this->csrfHeaders()), 409);
            $numberPayload['warehouseId'] = $sameContractWarehouse->toArray()['id'];
            $numberPayload['zones'] = [];
            $numberPayload['requestKey'] = 'upd-same-contract-'.bin2hex(random_bytes(8));
            self::assertStatus($this->post('/inventory-receipt-imports/confirm', $numberPayload, $this->csrfHeaders()), 409);

            $spaced = $payload;
            $spaced['requestKey'] = ' '.$payload['requestKey'].' ';
            $againWithSpaces = $this->post('/inventory-receipt-imports/confirm', $spaced, $this->csrfHeaders());
            self::assertCreated($againWithSpaces);
            self::assertSame($confirmed->toArray()['id'], $againWithSpaces->toArray()['id']);
            $conflicting = $payload;
            $conflicting['units'] = [];
            self::assertStatus($this->post('/inventory-receipt-imports/confirm', $conflicting, $this->csrfHeaders()), 409);
            $lines = $this->get('/inventory-documents/'.$confirmed->toArray()['id'].'/lines')->toArray();
            $lines = $lines['hydra:member'] ?? $lines;
            self::assertCount(1, $lines);
            self::assertNull($lines[0]['productId']);
            self::assertSame('1', $lines[0]['sourceLineNumber']);
            self::assertSame($zone->toArray()['id'], $lines[0]['zoneId']);
        } finally {
            if (is_file($path)) unlink($path);
        }
    }

    public function testWarehouseReceiptDraftAndNestedLines(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId, $productId] = $this->createProduct($actor);

        $warehouse = $this->post('/warehouses', [
            'title' => 'Основной склад',
            'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122(),
            'description' => 'Для теста',
            'address' => 'Москва',
            'latitude' => '55.7558',
            'longitude' => '37.6173',
        ], $this->csrfHeaders());
        self::assertCreated($warehouse);
        $warehouseData = $warehouse->toArray();
        self::assertSame('55.755800', $warehouseData['latitude']);
        $warehouseId = $warehouseData['id'];

        self::assertOk($this->get('/warehouses/'.$warehouseId.'/products'));
        self::assertOk($this->get('/warehouses/'.$warehouseId.'/balances'));

        $request = [
            'warehouseId' => $warehouseId,
            'number' => 'Приход 1',
            'documentDate' => '2026-10-14',
            'requestKey' => 'request-'.$warehouseId,
        ];
        $document = $this->post('/inventory-documents', $request, $this->csrfHeaders());
        self::assertCreated($document);
        $documentId = $document->toArray()['id'];
        $zone = $this->post('/warehouse-zones', ['warehouseId' => $warehouseId, 'code' => 'A-'.bin2hex(random_bytes(4)), 'title' => 'Сектор А'], $this->csrfHeaders());
        self::assertCreated($zone);
        self::assertOk($this->get('/warehouse-zones'));
        $duplicateZone = $this->post('/warehouse-zones', ['warehouseId' => $warehouseId, 'code' => $zone->toArray()['code'], 'title' => 'Другая зона'], $this->csrfHeaders());
        self::assertStatus($duplicateZone, 409);
        self::assertUnprocessable($this->post('/inventory-documents/'.$documentId.'/lines', ['productId' => $productId, 'quantity' => '1', 'zoneId' => '999999999'], $this->csrfHeaders()));
        self::assertSame('receipt', $document->toArray()['type']);
        self::assertSame('draft', $document->toArray()['status']);
        self::assertSame($documentId, $this->post('/inventory-documents', $request, $this->csrfHeaders())->toArray()['id']);

        $line = $this->post('/inventory-documents/'.$documentId.'/lines', [
            'productId' => $productId,
            'quantity' => '12.5000',
            'zoneId' => $zone->toArray()['id'],
        ], $this->csrfHeaders());
        self::assertCreated($line);
        $lineData = $line->toArray();
        self::assertSame(1, $lineData['lineNumber']);
        self::assertSame($productId, $lineData['productId']);
        self::assertSame($unitId, $lineData['metricId']);
        self::assertSame($zone->toArray()['id'], $lineData['zoneId']);

        $listed = $this->get('/inventory-documents/'.$documentId.'/lines');
        self::assertOk($listed);
        $listedItems = $listed->toArray()['hydra:member'] ?? $listed->toArray();
        self::assertCount(1, $listedItems);

        $updated = $this->put('/inventory-documents/'.$documentId.'/lines/'.$lineData['id'], [
            'productId' => $productId,
            'quantity' => '13.25',
            'zoneId' => $zone->toArray()['id'],
        ], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame($lineData['id'], $updated->toArray()['id']);
        self::assertSame('13.2500', $updated->toArray()['quantity']);
        self::assertSame($zone->toArray()['id'], $updated->toArray()['zoneId']);

        $newMaterial = $this->post('/inventory-documents/'.$documentId.'/lines', [
            'title' => 'Новый материал', 'metricId' => $unitId, 'quantity' => '2',
        ], $this->csrfHeaders());
        self::assertCreated($newMaterial);
        self::assertNull($newMaterial->toArray()['productId']);
        self::assertSame('Новый материал', $newMaterial->toArray()['title']);
        $assignment = $this->post('/inventory-documents/'.$documentId.'/lines/estimate-position', ['lineIds' => [$lineData['id'], $newMaterial->toArray()['id']], 'estimatePositionId' => null], $this->csrfHeaders());
        self::assertCreated($assignment);
        $invalidAssignment = $this->post('/inventory-documents/'.$documentId.'/lines/estimate-position', ['lineIds' => [$lineData['id'], '999999999'], 'estimatePositionId' => null], $this->csrfHeaders());
        self::assertNotFound($invalidAssignment);
        self::assertNoContent($this->delete('/inventory-documents/'.$documentId.'/lines/'.$newMaterial->toArray()['id'], $this->csrfHeaders()));

        $other = $this->post('/inventory-documents', [
            'warehouseId' => $warehouseId,
            'number' => 'Приход 2',
            'documentDate' => '2026-10-14',
        ], $this->csrfHeaders());
        self::assertCreated($other);
        $mismatchedParent = $this->delete('/inventory-documents/'.$other->toArray()['id'].'/lines/'.$lineData['id'], $this->csrfHeaders());
        self::assertNotFound($mismatchedParent);

        self::assertNoContent($this->delete('/inventory-documents/'.$documentId.'/lines/'.$lineData['id'], $this->csrfHeaders()));

        $differentPayload = $request;
        $differentPayload['number'] = 'Другой номер';
        $conflict = $this->post('/inventory-documents', $differentPayload, $this->csrfHeaders());
        self::assertSame(409, $conflict->getStatusCode());
        self::assertSame('inventory_request_key_conflict', $conflict->toArray(false)['type']);
    }

    public function testPostingCreatesProductForDraftMaterial(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId] = $this->createProduct($actor);
        $warehouse = $this->post('/warehouses', ['title' => 'Склад', 'address' => 'Москва', 'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122()], $this->csrfHeaders());
        $document = $this->post('/inventory-documents', ['warehouseId' => $warehouse->toArray()['id'], 'number' => 'П-1', 'documentDate' => '2026-10-14'], $this->csrfHeaders());
        $id = $document->toArray()['id'];
        $title = 'Материал '.bin2hex(random_bytes(4));
        self::assertCreated($this->post('/inventory-documents/'.$id.'/lines', ['title' => $title, 'metricId' => $unitId, 'quantity' => '2'], $this->csrfHeaders()));
        self::assertCreated($this->post('/inventory-documents/'.$id.'/post', [], $this->csrfHeaders()));
        self::assertCreated($this->post('/inventory-documents/'.$id.'/post', [], $this->csrfHeaders()));
        $lines = $this->get('/inventory-documents/'.$id.'/lines')->toArray();
        $lines = $lines['hydra:member'] ?? $lines;
        self::assertNotNull($lines[0]['productId']);
        self::assertSame($title, $lines[0]['title']);
        self::assertStatus($this->post('/inventory-documents/'.$id.'/lines/estimate-position', ['lineIds' => [$lines[0]['id']], 'estimatePositionId' => null], $this->csrfHeaders()), 409);
    }

    public function testPostingConflictRollsBackCreatedProductsAndMovements(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId] = $this->createProduct($actor);
        $other = $this->post('/measurement-units', ['code' => 'other-'.bin2hex(random_bytes(4)), 'title' => 'другая'], $this->csrfHeaders());
        $conflictTitle = 'Конфликт '.bin2hex(random_bytes(4));
        self::assertCreated($this->post('/products', ['title' => $conflictTitle, 'metricId' => $other->toArray()['id'], 'metricRate' => '1'], $this->csrfHeaders()));
        do {
            $newTitle = 'Новый '.bin2hex(random_bytes(4));
        } while (hash('sha256', mb_strtolower($newTitle)) > hash('sha256', mb_strtolower($conflictTitle)));
        $warehouse = $this->post('/warehouses', ['title' => 'Склад отката', 'address' => 'Москва', 'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122()], $this->csrfHeaders());
        $document = $this->post('/inventory-documents', ['warehouseId' => $warehouse->toArray()['id'], 'number' => 'Откат', 'documentDate' => '2026-10-14'], $this->csrfHeaders());
        $id = $document->toArray()['id'];
        foreach ([$newTitle, $conflictTitle] as $title) {
            self::assertCreated($this->post('/inventory-documents/'.$id.'/lines', ['title' => $title, 'metricId' => $unitId, 'quantity' => '1'], $this->csrfHeaders()));
        }
        $response = $this->post('/inventory-documents/'.$id.'/post', [], $this->csrfHeaders());
        self::assertStatus($response, 409);
        self::assertSame('inventory_line_product_conflict', $response->toArray(false)['type']);
        $products = $this->em()->getRepository(\Cortex\Module\Catalog\Domain\Entity\Product::class);
        self::assertNull($products->findOneBy(['title' => $newTitle]));
        self::assertSame('draft', $this->get('/inventory-documents/'.$id)->toArray()['status']);
        $balances = $this->get('/warehouses/'.$warehouse->toArray()['id'].'/balances')->toArray();
        self::assertEmpty($balances['hydra:member'] ?? $balances);
    }

    public function testWarehouseGridCollectionAndLegacyPagination(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $customer = new Customer('Заказчик', $actor);
        $contract = new Contract('Договор', 'Москва', null, null, $actor, $actor, $customer);
        $this->em()->persist($customer);
        $this->em()->persist($contract);
        $this->em()->flush();
        $contractId = $contract->getId()->toRfc4122();
        $suffix = bin2hex(random_bytes(4));
        $warehouseA = $this->post('/warehouses', ['title' => 'Склад A '.$suffix, 'address' => 'Москва', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertCreated($warehouseA);
        $warehouseZ = $this->post('/warehouses', ['title' => 'Склад Z '.$suffix, 'address' => 'Тула', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertCreated($warehouseZ);

        $grid = $this->get('/warehouses?filter%5Bquery%5D='.$suffix.'&sort%5Btitle%5D=desc&perPage=30');
        self::assertOk($grid);
        $data = $grid->toArray();
        self::assertSame('inventory-warehouses', $data['table']['code']);
        self::assertSame(['title', 'address'], array_column($data['table']['columns'], 'key'));
        self::assertSame(2, $data['meta']['total']);
        self::assertSame($warehouseZ->toArray()['id'], $data['collection'][0]['id']);
        self::assertSame($warehouseA->toArray()['id'], $data['collection'][1]['id']);

        $legacy = $this->get('/warehouses?itemsPerPage=50&page=1');
        self::assertOk($legacy);
        $legacyData = $legacy->toArray();
        self::assertTrue(array_is_list($legacyData) || isset($legacyData['hydra:member']) || isset($legacyData['member']) || isset($legacyData['collection']));
    }

    public function testWarehouseFiltersAndSoftDelete(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $customer = new Customer('Заказчик склада', $actor);
        $contract = new Contract('Договор склада', 'Москва', null, null, $actor, $actor, $customer);
        $estimate = new Estimate('Смета склада');
        $estimate->assignTo($contract);
        $warehouse = new Warehouse('Склад договора', 'Описание', 'Москва', null, null, $actor, $contract);
        foreach ([$customer, $contract, $estimate, $warehouse] as $entity) {
            $this->em()->persist($entity);
        }
        $this->em()->flush();
        $id = (string) $warehouse->getId();
        $contractId = $contract->getId()->toRfc4122();
        $estimateId = $estimate->getId()->toRfc4122();

        $grid = $this->get('/warehouses?filter%5BcontractId%5D='.$contractId.'&filter%5BestimateId%5D='.$estimateId);
        self::assertOk($grid);
        $data = $grid->toArray();
        self::assertSame(1, $data['meta']['total']);
        self::assertSame($id, $data['collection'][0]['id']);
        self::assertContains($contractId, array_column($data['table']['filters'][0]['items'], 'id'));
        self::assertContains($estimateId, array_column($data['table']['filters'][1]['items'], 'id'));
        self::assertSame(0, $this->get('/warehouses?filter%5BestimateId%5D='.Uuid::v7()->toRfc4122())->toArray()['meta']['total']);
        self::assertStatus($this->get('/warehouses?filter%5BestimateId%5D=invalid'), 400);
        $created = $this->post('/warehouses', ['title' => 'Новый склад договора', 'address' => 'Москва', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertCreated($created);
        self::assertSame($contractId, $created->toArray()['contractId']);
        self::assertUnprocessable($this->post('/warehouses', ['title' => 'Без договора', 'address' => 'Москва'], $this->csrfHeaders()));
        $updated = $this->put('/warehouses/'.$id, ['title' => 'Новое название', 'address' => 'Тула', 'description' => 'Описание'], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame($contractId, $updated->toArray()['contractId']);
        self::assertUnprocessable($this->put('/warehouses/'.$id, ['title' => 'Новое название', 'address' => 'Тула', 'contractId' => Uuid::v7()->toRfc4122()], $this->csrfHeaders()));
        self::assertUnprocessable($this->put('/warehouses/'.$id, ['title' => 'Новое название', 'address' => 'Тула', 'contractId' => null], $this->csrfHeaders()));
        $relinked = $this->put('/warehouses/'.$id, ['title' => 'Новое название', 'address' => 'Тула', 'contractId' => $contractId], $this->csrfHeaders());
        self::assertOk($relinked);
        self::assertSame($contractId, $relinked->toArray()['contractId']);
        self::assertNoContent($this->delete('/warehouses/'.$id, $this->csrfHeaders()));
        self::assertNotFound($this->get('/warehouses/'.$id));
        self::assertSame(1, $this->get('/warehouses?filter%5BcontractId%5D='.$contractId)->toArray()['meta']['total']);
    }

    /** @return array{string, string} */
    private function createProduct(User $actor): array
    {
        $suffix = bin2hex(random_bytes(4));
        $unitResponse = $this->post('/measurement-units', ['code' => 'inventory-'.$suffix, 'title' => 'шт'], $this->csrfHeaders());
        self::assertCreated($unitResponse);
        $unitId = $unitResponse->toArray()['id'];
        $product = $this->post('/products', ['title' => 'Товар '.$suffix, 'metricId' => $unitId, 'metricRate' => '1'], $this->csrfHeaders());
        self::assertCreated($product);

        return [$unitId, $product->toArray()['id']];
    }

    private function createWarehouseContract(User $actor): Contract
    {
        $actor = $this->em()->getReference(User::class, $actor->getId());
        $customer = new Customer('Заказчик склада', $actor);
        $contract = new Contract('Договор '.bin2hex(random_bytes(4)), 'Москва', null, null, $actor, $actor, $customer);
        $this->em()->persist($customer);
        $this->em()->persist($contract);
        $this->em()->flush();

        return $contract;
    }

    public function testWarehouseRejectsIncompleteCoordinatesAndViewIsRestricted(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $invalid = $this->post('/warehouses', ['title' => 'Некорректный склад', 'address' => 'Москва', 'latitude' => '55.0'], $this->csrfHeaders());
        self::assertUnprocessable($invalid);

        $observer = $this->createUser(['ROLE_OBSERVER']);
        self::assertOk($this->login($observer));
        self::assertForbidden($this->get('/warehouses'));
        self::assertForbidden($this->get('/inventory-documents'));
    }

    public function testDraftLinePreventsCatalogProductRemoval(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [, $productId] = $this->createProduct($actor);
        $warehouse = $this->post('/warehouses', ['title' => 'Склад удаления', 'address' => 'Москва', 'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122()], $this->csrfHeaders());
        $warehouseId = $warehouse->toArray()['id'];
        $document = $this->post(
            '/inventory-documents',
            ['warehouseId' => $warehouseId, 'number' => 'Н-1', 'documentDate' => '2026-10-14'],
            $this->csrfHeaders()
        );
        $documentId = $document->toArray()['id'];
        self::assertCreated($this->post('/inventory-documents/'.$documentId.'/lines', ['productId' => $productId, 'quantity' => '1'], $this->csrfHeaders()));

        $blocked = $this->delete('/products/'.$productId, $this->csrfHeaders());
        self::assertSame(409, $blocked->getStatusCode());
        self::assertSame('product_in_use', $blocked->toArray(false)['type']);
    }

    public function testPostingAndReversalAreIdempotentAndKeepMovements(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId, $productId] = $this->createProduct($actor);
        $warehouse = $this->post('/warehouses', ['title' => 'Склад проведения', 'address' => 'Москва', 'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122()], $this->csrfHeaders());
        $warehouseId = $warehouse->toArray()['id'];
        $document = $this->post('/inventory-documents', [
            'warehouseId' => $warehouseId,
            'number' => 'Н-POST',
            'documentDate' => '2026-10-14',
        ], $this->csrfHeaders());
        self::assertCreated($document);
        $documentId = $document->toArray()['id'];
        $zone = $this->post('/warehouse-zones', ['warehouseId' => $warehouseId, 'code' => 'REV-'.bin2hex(random_bytes(4)), 'title' => 'Зона отмены'], $this->csrfHeaders());
        self::assertCreated($this->post('/inventory-documents/'.$documentId.'/lines', [
            'productId' => $productId,
            'quantity' => '12.5000',
            'zoneId' => $zone->toArray()['id'],
        ], $this->csrfHeaders()));

        $posted = $this->post('/inventory-documents/'.$documentId.'/post', [], $this->csrfHeaders());
        self::assertCreated($posted);
        self::assertSame('posted', $posted->toArray()['status']);
        $repeatedPost = $this->post('/inventory-documents/'.$documentId.'/post', [], $this->csrfHeaders());
        self::assertCreated($repeatedPost);
        self::assertSame($documentId, $repeatedPost->toArray()['id']);
        $balances = $this->get('/warehouses/'.$warehouseId.'/balances')->toArray();
        $items = $balances['hydra:member'] ?? $balances;
        self::assertCount(1, $items);
        self::assertSame('12.5000', $items[0]['quantity']);
        self::assertSame($unitId, $items[0]['metricId']);

        $secondWarehouse = $this->post('/warehouses', ['title' => 'Второй склад', 'address' => 'Тула', 'contractId' => $this->createWarehouseContract($actor)->getId()->toRfc4122()], $this->csrfHeaders());
        $secondWarehouseId = $secondWarehouse->toArray()['id'];
        $secondDocument = $this->post('/inventory-documents', [
            'warehouseId' => $secondWarehouseId,
            'number' => 'Н-SECOND',
            'documentDate' => '2026-10-14',
        ], $this->csrfHeaders());
        $secondDocumentId = $secondDocument->toArray()['id'];
        self::assertCreated($this->post('/inventory-documents/'.$secondDocumentId.'/lines', [
            'productId' => $productId,
            'quantity' => '3.0000',
        ], $this->csrfHeaders()));
        self::assertCreated($this->post('/inventory-documents/'.$secondDocumentId.'/post', [], $this->csrfHeaders()));

        $reversal = $this->post('/inventory-documents/'.$documentId.'/reverse', ['reason' => 'Ошибочный приход'], $this->csrfHeaders());
        self::assertCreated($reversal);
        $reversalData = $reversal->toArray();
        self::assertSame('receipt_reversal', $reversalData['type']);
        self::assertSame('posted', $reversalData['status']);
        self::assertSame($documentId, $reversalData['reversesDocumentId']);
        self::assertSame('Ошибочный приход', $reversalData['reversalReason']);
        $reversedLines = $this->get('/inventory-documents/'.$reversalData['id'].'/lines')->toArray();
        $reversedLines = $reversedLines['hydra:member'] ?? $reversedLines;
        self::assertSame($zone->toArray()['id'], $reversedLines[0]['zoneId']);
        self::assertSame(
            $reversalData['id'],
            $this->post('/inventory-documents/'.$documentId.'/reverse', ['reason' => 'Повтор'], $this->csrfHeaders())->toArray()['id']
        );

        $balances = $this->get('/warehouses/'.$warehouseId.'/balances')->toArray();
        $items = $balances['hydra:member'] ?? $balances;
        self::assertSame('0.0000', $items[0]['quantity']);
        $secondBalances = $this->get('/warehouses/'.$secondWarehouseId.'/balances')->toArray();
        $secondItems = $secondBalances['hydra:member'] ?? $secondBalances;
        self::assertSame('3.0000', $secondItems[0]['quantity']);
        $connection = static::getContainer()->get('doctrine')->getConnection();
        self::assertSame(3, (int)$connection->fetchOne('SELECT COUNT(*) FROM inventory_stock_movement'));
        self::assertSame(3, (int)$connection->fetchOne('SELECT COUNT(*) FROM inventory_document_line'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }
}
