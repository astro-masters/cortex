<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Catalog;

use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class ProductCollectionModesTest extends IdentityApiTestCase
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
        $unit = $this->post('/measurement-units', ['code' => 'modes-'.$suffix, 'title' => 'шт'], $this->csrfHeaders());
        self::assertCreated($unit);
        $unitId = $unit->toArray()['id'];
        self::assertCreated($this->post('/products', [
            'title' => 'Проверка режимов '.$suffix,
            'metricId' => $unitId,
            'metricRate' => '1',
        ], $this->csrfHeaders()));

        $legacy = $this->get('/products?title='.rawurlencode($suffix).'&metricId='.$unitId.'&itemsPerPage=1');
        self::assertOk($legacy);
        self::assertSame(['page' => 1, 'perPage' => 1, 'total' => 1, 'cntPages' => 1], $legacy->toArray()['meta']);
        self::assertSame('Проверка режимов '.$suffix, $legacy->toArray()['collection'][0]['title']);

        $grid = $this->get('/products?filter%5Bquery%5D='.rawurlencode($suffix).'&sort%5Btitle%5D=asc&perPage=30');
        self::assertOk($grid);
        self::assertSame('catalog-products', $grid->toArray()['table']['code']);
        self::assertSame(1, $grid->toArray()['meta']['total']);
        self::assertSame('Проверка режимов '.$suffix, $grid->toArray()['collection'][0]['title']);
    }
}
