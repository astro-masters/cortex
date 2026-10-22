<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Inventory;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class InventoryApiTest extends IdentityApiTestCase
{
    public function testWarehouseReceiptDraftAndNestedLines(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        [$unitId, $productId] = $this->createProduct($actor);

        $warehouse = $this->post('/warehouses', [
            'title' => 'Основной склад',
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
        self::assertSame('receipt', $document->toArray()['type']);
        self::assertSame('draft', $document->toArray()['status']);
        self::assertSame($documentId, $this->post('/inventory-documents', $request, $this->csrfHeaders())->toArray()['id']);

        $line = $this->post('/inventory-documents/'.$documentId.'/lines', [
            'productId' => $productId,
            'quantity' => '12.5000',
        ], $this->csrfHeaders());
        self::assertCreated($line);
        $lineData = $line->toArray();
        self::assertSame(1, $lineData['lineNumber']);
        self::assertSame($productId, $lineData['productId']);
        self::assertSame($unitId, $lineData['metricId']);

        $listed = $this->get('/inventory-documents/'.$documentId.'/lines');
        self::assertOk($listed);
        $listedItems = $listed->toArray()['hydra:member'] ?? $listed->toArray();
        self::assertCount(1, $listedItems);

        $updated = $this->put('/inventory-documents/'.$documentId.'/lines/'.$lineData['id'], [
            'productId' => $productId,
            'quantity' => '13.25',
        ], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame($lineData['id'], $updated->toArray()['id']);
        self::assertSame('13.2500', $updated->toArray()['quantity']);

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

    public function testWarehouseGridCollectionAndLegacyPagination(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $suffix = bin2hex(random_bytes(4));
        $warehouseA = $this->post('/warehouses', ['title' => 'Склад A '.$suffix, 'address' => 'Москва'], $this->csrfHeaders());
        self::assertCreated($warehouseA);
        $warehouseZ = $this->post('/warehouses', ['title' => 'Склад Z '.$suffix, 'address' => 'Тула'], $this->csrfHeaders());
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
        $warehouse = $this->post('/warehouses', ['title' => 'Склад удаления', 'address' => 'Москва'], $this->csrfHeaders());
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
        $warehouse = $this->post('/warehouses', ['title' => 'Склад проведения', 'address' => 'Москва'], $this->csrfHeaders());
        $warehouseId = $warehouse->toArray()['id'];
        $document = $this->post('/inventory-documents', [
            'warehouseId' => $warehouseId,
            'number' => 'Н-POST',
            'documentDate' => '2026-10-14',
        ], $this->csrfHeaders());
        self::assertCreated($document);
        $documentId = $document->toArray()['id'];
        self::assertCreated($this->post('/inventory-documents/'.$documentId.'/lines', [
            'productId' => $productId,
            'quantity' => '12.5000',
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

        $secondWarehouse = $this->post('/warehouses', ['title' => 'Второй склад', 'address' => 'Тула'], $this->csrfHeaders());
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
