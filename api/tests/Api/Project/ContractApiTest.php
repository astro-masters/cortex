<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Project;

use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use Cortex\Tests\Traits\CountsSqlQueries;
use Symfony\Component\Uid\Uuid;

final class ContractApiTest extends IdentityApiTestCase
{
    use CountsSqlQueries;

    private string $customerId;

    public function testContractCollectionIsPaginated(): void
    {
        $first = $this->post('/contracts', [
            'number' => 'А-001',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders())->toArray();
        $second = $this->post('/contracts', [
            'number' => 'Б-001',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders())->toArray();

        $pageOne = $this->get('/contracts?page=1&itemsPerPage=1');
        $pageTwo = $this->get('/contracts?page=2&itemsPerPage=1');

        self::assertOk($pageOne);
        self::assertOk($pageTwo);
        self::assertSame([$first['id']], array_column($pageOne->toArray(), 'id'));
        self::assertSame([$second['id']], array_column($pageTwo->toArray(), 'id'));
    }

    public function testContractCollectionDoesNotAddQueriesForEachContract(): void
    {
        for ($index = 0; $index < 20; ++$index) {
            $this->post('/contracts', [
                'number' => sprintf('SQL-%03d', $index),
                'address' => 'Москва',
                'customerId' => $this->customerId,
            ], $this->csrfHeaders());
        }

        $single = $this->countQueriesForGet('/contracts?page=1&itemsPerPage=1');
        $collection = $this->countQueriesForGet('/contracts?page=1&itemsPerPage=20');

        self::assertLessThanOrEqual(
            $single + 2,
            $collection,
            sprintf('Число SQL-запросов выросло с %d до %d для коллекции из 20 договоров.', $single, $collection),
        );
    }

    public function testContractCollectionClampsPageSizeToOneAndOneHundred(): void
    {
        for ($index = 0; $index < 101; ++$index) {
            $this->post('/contracts', [
                'number' => sprintf('Граница-%03d', $index),
                'address' => 'Москва',
                'customerId' => $this->customerId,
            ], $this->csrfHeaders());
        }

        $minimum = $this->get('/contracts?page=0&itemsPerPage=0');
        $maximum = $this->get('/contracts?page=1&itemsPerPage=101');

        self::assertOk($minimum);
        self::assertOk($maximum);
        self::assertCount(1, $minimum->toArray());
        self::assertCount(100, $maximum->toArray());
    }

    public function testContractDocumentsAndOverviewHaveBoundedQueryGrowth(): void
    {
        $contract = $this->post('/contracts', [
            'number' => 'SQL-DOC-'.bin2hex(random_bytes(3)),
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders())->toArray();
        $actor = $this->createUser();
        $objectKeys = [];

        try {
            for ($index = 0; $index < 1; ++$index) {
                $content = 'Тестовый файл '.$index;
                $stream = fopen('php://temp', 'w+b');
                self::assertIsResource($stream);
                fwrite($stream, $content);
                rewind($stream);
                $file = $this->service(StoredFileService::class)->store(
                    'Файл '.$index.'.pdf',
                    'application/pdf',
                    strlen($content),
                    hash('sha256', $content),
                    $actor->getId(),
                    $stream,
                );
                fclose($stream);
                $objectKeys[] = $file->getObjectKey();
                $attached = $this->post('/contracts/'.$contract['id'].'/documents', [
                    'fileId' => $file->getId()->toRfc4122(),
                    'category' => 'contract',
                ], $this->csrfHeaders());
                self::assertCreated($attached);
            }
            $single = $this->countQueriesForGet('/contracts/'.$contract['id'].'/documents');
            $smallOverviewQueries = $this->countQueriesForGet('/contracts/'.$contract['id'].'/overview');
            self::assertCount(1, $this->get('/contracts/'.$contract['id'].'/documents')->toArray());
            self::assertSame(1, $this->get('/contracts/'.$contract['id'].'/overview')->toArray()['documentCount']);

            for ($index = 1; $index < 20; ++$index) {
                $content = 'Тестовый файл '.$index;
                $stream = fopen('php://temp', 'w+b');
                self::assertIsResource($stream);
                fwrite($stream, $content);
                rewind($stream);
                $file = $this->service(StoredFileService::class)->store(
                    'Файл '.$index.'.pdf',
                    'application/pdf',
                    strlen($content),
                    hash('sha256', $content),
                    $actor->getId(),
                    $stream,
                );
                fclose($stream);
                $objectKeys[] = $file->getObjectKey();
                $attached = $this->post('/contracts/'.$contract['id'].'/documents', [
                    'fileId' => $file->getId()->toRfc4122(),
                    'category' => 'contract',
                ], $this->csrfHeaders());
                self::assertCreated($attached);
            }

            $collection = $this->countQueriesForGet('/contracts/'.$contract['id'].'/documents');
            self::assertLessThanOrEqual($single + 2, $collection);
            $documents = $this->get('/contracts/'.$contract['id'].'/documents')->toArray();
            self::assertCount(20, $documents);

            $overviewQueries = $this->countQueriesForGet('/contracts/'.$contract['id'].'/overview');
            $overview = $this->get('/contracts/'.$contract['id'].'/overview')->toArray();
            self::assertSame(20, $overview['documentCount']);
            self::assertCount(5, $overview['recentDocuments']);
            self::assertLessThanOrEqual($smallOverviewQueries + 2, $overviewQueries);
            self::assertSame(
                array_slice(array_column($documents, 'id'), 0, 5),
                array_column($overview['recentDocuments'], 'id'),
            );
        } finally {
            foreach ($objectKeys as $objectKey) {
                $this->service(ObjectStorageInterface::class)->delete($objectKey);
            }
        }
    }

    public function testSearchAndOverviewWithoutEstimate(): void
    {
        $contract = $this->post('/contracts', ['number' => 'ПОИСК-01', 'address' => 'Тула', 'customerId' => $this->customerId], $this->csrfHeaders())->toArray();
        $found = $this->get('/contracts?query=%D0%BF%D0%BE%D0%B8%D1%81%D0%BA')->toArray();
        self::assertSame([$contract['id']], array_column($found, 'id'));

        $overview = $this->get('/contracts/'.$contract['id'].'/overview');
        self::assertOk($overview);
        self::assertNull($overview->toArray()['estimateVersionId']);
        self::assertSame(0, $overview->toArray()['plannedWorkCount']);
        self::assertSame(3, $overview->toArray()['warehouseCount']);
        self::assertSame([], $overview->toArray()['recentDocuments']);
    }

    public function testCompletedContractRejectsChangesUntilReopened(): void
    {
        $contract = $this->post('/contracts', ['number' => 'СТАТУС-01', 'address' => 'Москва', 'customerId' => $this->customerId], $this->csrfHeaders())->toArray();
        $id = $contract['id'];
        self::assertSame('active', $contract['status']);
        $completed = $this->patch('/contracts/'.$id.'/status', ['status' => 'completed'], $this->csrfHeaders());
        self::assertOk($completed);
        self::assertSame('completed', $completed->toArray()['status']);
        self::assertNotNull($completed->toArray()['completedAt']);

        $update = $this->put('/contracts/'.$id, ['number' => 'СТАТУС-02', 'address' => 'Москва', 'customerId' => $this->customerId], $this->csrfHeaders());
        self::assertSame(409, $update->getStatusCode());
        self::assertSame(409, $this->delete('/contracts/'.$id, $this->csrfHeaders())->getStatusCode());
        self::assertSame(409, $this->post('/contracts/'.$id.'/documents', ['fileId' => Uuid::v7()->toRfc4122()], $this->csrfHeaders())->getStatusCode());

        $reopened = $this->patch('/contracts/'.$id.'/status', ['status' => 'active'], $this->csrfHeaders());
        self::assertOk($reopened);
        self::assertNull($reopened->toArray()['completedAt']);
        self::assertOk($this->put('/contracts/'.$id, ['number' => 'СТАТУС-02', 'address' => 'Москва', 'customerId' => $this->customerId], $this->csrfHeaders()));
    }

    public function testContractLifecycleAndDefaultResponsible(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $created = $this->post('/contracts', [
            'number' => 'Д-001',
            'address' => 'Москва, Тверская улица, 1',
            'customerId' => $this->customerId,
            'latitude' => '55.755800',
            'longitude' => '37.617300',
            'description' => '  Первичное описание  ',
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $contract = $created->toArray();
        self::assertSame($actor->getId()->toRfc4122(), $contract['responsibleId']);
        self::assertSame('Д-001', $contract['number']);
        self::assertSame($this->customerId, $contract['customerId']);
        self::assertSame('Заказчик тестов', $contract['customerTitle']);
        self::assertSame('Первичное описание', $contract['description']);
        self::assertNotEmpty($contract['userCreatedId']);
        $id = $contract['id'];
        $warehouses = $this->repo(Warehouse::class)->findBy(['contract' => $id]);
        self::assertCount(3, $warehouses);
        $titles = array_map(static fn (Warehouse $warehouse): string => $warehouse->getTitle(), $warehouses);
        self::assertEqualsCanonicalizing(['Основные материалы', 'Расходники', 'Инструменты'], $titles);
        foreach ($warehouses as $warehouse) {
            self::assertSame('Москва, Тверская улица, 1', $warehouse->getAddress());
        }

        $updated = $this->put('/contracts/'.$id, [
            'number' => 'Д-001/1',
            'address' => 'Москва, Тверская улица, 2',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame($actor->getId()->toRfc4122(), $updated->toArray()['responsibleId']);
        self::assertNull($updated->toArray()['latitude']);
        self::assertNull($updated->toArray()['description'], 'PUT без description очищает ранее сохранённое описание.');

        $emptyDescription = $this->post('/contracts', [
            'number' => 'Д-001/2',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'description' => '   ',
        ], $this->csrfHeaders());
        self::assertCreated($emptyDescription);
        self::assertNull($emptyDescription->toArray()['description']);

        $tooLongDescription = $this->post('/contracts', [
            'number' => 'Д-001/3',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'description' => str_repeat('а', 5001),
        ], $this->csrfHeaders());
        self::assertUnprocessable($tooLongDescription);

        self::assertNoContent($this->delete('/contracts/'.$id, $this->csrfHeaders()));
        self::assertNotFound($this->get('/contracts/'.$id));
    }

    public function testContractCreatesThreeWarehousesWithOverrides(): void
    {
        $created = $this->post('/contracts', [
            'number' => 'Склады-001', 'address' => 'Москва', 'customerId' => $this->customerId,
            'latitude' => '55.000000', 'longitude' => '37.000000',
            'warehouses' => [
                ['title' => 'Материалы объекта'],
                ['title' => 'Расходники', 'address' => 'Тула', 'latitude' => '54.200000', 'longitude' => '37.600000'],
                ['title' => 'Инструменты'],
            ],
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $id = $created->toArray()['id'];
        $items = $this->repo(Warehouse::class)->findBy(['contract' => $id], ['title' => 'ASC']);
        self::assertCount(3, $items);
        $byTitle = [];
        foreach ($items as $item) {
            $byTitle[$item->getTitle()] = $item;
        }
        self::assertArrayHasKey('Инструменты', $byTitle);
        self::assertSame('Москва', $byTitle['Материалы объекта']->getAddress());
        self::assertSame('55.000000', $byTitle['Материалы объекта']->getLatitude());
        self::assertSame('Тула', $byTitle['Расходники']->getAddress());
        $grid = $this->get('/warehouses?filter%5BcontractId%5D='.$id)->toArray();
        self::assertCount(3, $grid['collection']);
        self::assertSame($id, $grid['collection'][0]['contractId']);
    }

    public function testInvalidWarehouseNamesDoNotCreateContract(): void
    {
        $response = $this->post('/contracts', [
            'number' => 'Склады-ошибка', 'address' => 'Москва', 'customerId' => $this->customerId,
            'warehouses' => [['title' => 'Один'], ['title' => ' Один '], ['title' => 'Три']],
        ], $this->csrfHeaders());
        self::assertUnprocessable($response);
        self::assertSame('warehouse_title_duplicate', $response->toArray(false)['type']);
        self::assertSame([], $this->repo(Contract::class)->findBy(['number' => 'Склады-ошибка']));
    }

    public function testCoordinatesMustBeCompleteAndInRange(): void
    {
        $incomplete = $this->post('/contracts', [
            'number' => 'Д-002',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'latitude' => '55.000000',
        ], $this->csrfHeaders());
        self::assertUnprocessable($incomplete);
        self::assertSame('coordinates_incomplete', $incomplete->toArray(false)['type']);

        $outOfRange = $this->post('/contracts', [
            'number' => 'Д-003',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'latitude' => '91.000000',
            'longitude' => '37.000000',
        ], $this->csrfHeaders());
        self::assertUnprocessable($outOfRange);
        self::assertSame('latitude_out_of_range', $outOfRange->toArray(false)['type']);
    }

    public function testContractAndWarehouseCoordinatesKeepDistinctValidationErrors(): void
    {
        $contract = $this->post('/contracts', [
            'number' => 'Координаты формат',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'latitude' => '1e1',
            'longitude' => '37',
        ], $this->csrfHeaders());
        self::assertUnprocessable($contract);

        $warehouse = $this->post('/contracts', [
            'number' => 'Склад координаты формат',
            'address' => 'Москва',
            'customerId' => $this->customerId,
            'warehouses' => [
                ['title' => 'Материалы', 'latitude' => 55, 'longitude' => 37],
                ['title' => 'Расходники'],
                ['title' => 'Инструменты'],
            ],
        ], $this->csrfHeaders());
        self::assertUnprocessable($warehouse);
        self::assertSame('warehouse_coordinates_invalid', $warehouse->toArray(false)['type']);
    }

    public function testCustomerIsRequiredAndDeletedCustomerRemainsVisibleInContract(): void
    {
        $missingCustomer = $this->post('/contracts', [
            'number' => 'Д-006',
            'address' => 'Москва',
        ], $this->csrfHeaders());
        self::assertUnprocessable($missingCustomer);

        $unknownCustomer = $this->post('/contracts', [
            'number' => 'Д-009',
            'address' => 'Москва',
            'customerId' => Uuid::v7()->toRfc4122(),
        ], $this->csrfHeaders());
        self::assertUnprocessable($unknownCustomer);
        self::assertSame('customer_not_found', $unknownCustomer->toArray(false)['type']);

        $created = $this->post('/contracts', [
            'number' => 'Д-007',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $contractId = $created->toArray()['id'];

        self::assertNoContent($this->delete('/customers/'.$this->customerId, $this->csrfHeaders()));
        $rejected = $this->post('/contracts', [
            'number' => 'Д-008',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders());
        self::assertUnprocessable($rejected);
        self::assertSame('customer_not_found', $rejected->toArray(false)['type']);
        $contract = $this->get('/contracts/'.$contractId);
        self::assertOk($contract);
        self::assertSame('Заказчик тестов', $contract->toArray()['customerTitle']);
    }

    public function testDocumentAttachmentAndDetachment(): void
    {
        $created = $this->post('/contracts', [
            'number' => 'Д-004',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $contractId = $created->toArray()['id'];

        $content = 'Документация договора';
        $stream = fopen('php://temp', 'w+b');
        self::assertIsResource($stream);
        fwrite($stream, $content);
        rewind($stream);
        $file = $this->service(StoredFileService::class)->store(
            'Договор.pdf',
            'application/pdf',
            strlen($content),
            hash('sha256', $content),
            $this->createUser()->getId(),
            $stream,
        );
        fclose($stream);

        try {
            $attached = $this->post('/contracts/'.$contractId.'/documents', [
                'fileId' => $file->getId()->toRfc4122(),
                'category' => 'contract',
            ], $this->csrfHeaders());
            self::assertCreated($attached);
            self::assertSame($file->getId()->toRfc4122(), $attached->toArray()['fileId']);
            self::assertSame('contract', $attached->toArray()['category']);
            self::assertSame(strlen($content), $attached->toArray()['size']);
            self::assertNotEmpty($attached->toArray()['attachedByName']);
            self::assertSame(409, $this->post('/contracts/'.$contractId.'/documents', [
                'fileId' => $file->getId()->toRfc4122(),
            ], $this->csrfHeaders())->getStatusCode());

            $overview = $this->get('/contracts/'.$contractId.'/overview');
            self::assertSame(1, $overview->toArray()['documentCount']);
            self::assertSame($attached->toArray()['id'], $overview->toArray()['recentDocuments'][0]['id']);

            $documents = $this->get('/contracts/'.$contractId.'/documents');
            self::assertOk($documents);
            self::assertCount(1, $documents->toArray());

            self::assertNoContent(
                $this->delete(
                    '/contracts/'.$contractId.'/documents/'.$attached->toArray()['id'],
                    $this->csrfHeaders(),
                )
            );
            self::assertSame([], $this->get('/contracts/'.$contractId.'/documents')->toArray());
        } finally {
            $this->service(ObjectStorageInterface::class)->delete($file->getObjectKey());
        }
    }

    public function testObserverCannotReadContracts(): void
    {
        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));
        self::assertForbidden($this->get('/contracts'));
    }

    public function testContractExposesLatestPublishedEstimateVersion(): void
    {
        $created = $this->post('/contracts', [
            'number' => 'Д-005',
            'address' => 'Москва',
            'customerId' => $this->customerId,
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $contractId = $created->toArray()['id'];
        $contract = $this->repo(Contract::class)->find($contractId);
        self::assertInstanceOf(Contract::class, $contract);
        $actor = $contract->getUserCreated();

        $estimate = new Estimate('Смета договора');
        $estimate->assignTo($contract);
        $this->em()->persist($estimate);
        $versions = [];
        foreach ([1, 2] as $number) {
            $import = new EstimateImport($estimate, Uuid::v7(), str_repeat('a', 64), null, $actor, $contract);
            $import->assignTask(Uuid::v7());
            $import->markPublished($estimate);
            $version = new EstimateVersion($estimate, $import, $number);
            $this->em()->persist($import);
            $this->em()->persist($version);
            $versions[] = $version;
        }
        $this->em()->flush();

        $current = $this->get('/contracts/'.$contractId.'/estimate');
        self::assertOk($current);
        self::assertSame($estimate->getId()->toRfc4122(), $current->toArray()['id']);
        self::assertSame(2, $current->toArray()['currentVersionNumber']);
        self::assertSame($versions[1]->getId()->toRfc4122(), $current->toArray()['currentVersionId']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
        $customer = $this->post('/customers', ['title' => 'Заказчик тестов'], $this->csrfHeaders());
        self::assertCreated($customer);
        $this->customerId = $customer->toArray()['id'];
    }
}
