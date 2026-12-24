<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Inventory;

use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class WarehouseCollectionModesTest extends IdentityApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }

    public function testGridAndLegacyCollectionsKeepTheirContracts(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $suffix = bin2hex(random_bytes(4));
        $customer = new Customer('Заказчик '.$suffix, $actor);
        $contract = new Contract('Договор '.$suffix, 'Москва', null, null, $actor, $actor, $customer);
        $this->em()->persist($customer);
        $this->em()->persist($contract);
        $this->em()->flush();
        $warehouse = $this->post('/warehouses', [
            'title' => 'Склад '.$suffix,
            'address' => 'Москва',
            'contractId' => $contract->getId()->toRfc4122(),
        ], $this->csrfHeaders());
        self::assertCreated($warehouse);

        $legacy = $this->get('/warehouses?itemsPerPage=1&page=1');
        self::assertOk($legacy);
        $legacyData = $legacy->toArray();
        self::assertTrue(array_is_list($legacyData) || isset($legacyData['hydra:member']) || isset($legacyData['member']) || isset($legacyData['collection']));
        $legacyItems = $legacyData['hydra:member'] ?? $legacyData['member'] ?? $legacyData['collection'] ?? $legacyData;
        self::assertCount(1, $legacyItems);

        $grid = $this->get('/warehouses?filter%5Bquery%5D='.$suffix.'&sort%5Btitle%5D=asc&perPage=30');
        self::assertOk($grid);
        self::assertSame('inventory-warehouses', $grid->toArray()['table']['code']);
        self::assertSame(1, $grid->toArray()['meta']['total']);
        self::assertSame($warehouse->toArray()['id'], $grid->toArray()['collection'][0]['id']);
    }
}
