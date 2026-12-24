<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Inventory;

use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class WarehouseZoneApiTest extends IdentityApiTestCase
{
    public function testZoneCollectionKeepsTitleOrderingAndWarehouseId(): void
    {
        $this->synchronizeRbac();
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $customer = $this->post('/customers', ['title' => 'Зоны теста'], $this->csrfHeaders())->toArray();
        $contract = $this->post('/contracts', [
            'number' => 'ZONE-'.bin2hex(random_bytes(3)),
            'address' => 'Москва',
            'customerId' => $customer['id'],
        ], $this->csrfHeaders())->toArray();
        $warehouse = $this->post('/warehouses', [
            'title' => 'Зоны',
            'address' => 'Москва',
            'contractId' => $contract['id'],
        ], $this->csrfHeaders())->toArray();

        self::assertCreated($this->post('/warehouse-zones', [
            'warehouseId' => $warehouse['id'],
            'code' => 'Z-B',
            'title' => 'Бета',
        ], $this->csrfHeaders()));
        self::assertCreated($this->post('/warehouse-zones', [
            'warehouseId' => $warehouse['id'],
            'code' => 'Z-A',
            'title' => 'Альфа',
        ], $this->csrfHeaders()));

        $zones = $this->get('/warehouse-zones');

        self::assertOk($zones);
        self::assertSame(['Альфа', 'Бета'], array_column($zones->toArray(), 'title'));
        self::assertSame([$warehouse['id'], $warehouse['id']], array_column($zones->toArray(), 'warehouseId'));
    }
}
