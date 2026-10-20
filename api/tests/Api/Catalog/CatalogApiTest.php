<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Catalog;

use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class CatalogApiTest extends IdentityApiTestCase
{
    public function testCatalogUnitAliasAndProductLifecycle(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $suffix = bin2hex(random_bytes(4));
        $unit = $this->post('/measurement-units', ['code' => 'unit-'.$suffix, 'title' => 'шт'], $this->csrfHeaders());
        self::assertCreated($unit);
        $unitId = $unit->toArray()['id'];
        self::assertMatchesRegularExpression('/^[0-9]+$/', $unitId);

        $alias = $this->post('/measurement-units/'.$unitId.'/aliases', ['alias' => " ШТ\u{00A0}"], $this->csrfHeaders());
        self::assertCreated($alias);
        self::assertSame('шт', $alias->toArray()['alias']);
        self::assertNoContent($this->delete('/measurement-units/'.$unitId.'/aliases/'.$alias->toArray()['id'], $this->csrfHeaders()));

        $product = $this->post('/products', ['title' => 'Кабель ВВГ 3×2,5', 'metricId' => $unitId, 'metricRate' => '0.5'], $this->csrfHeaders());
        self::assertCreated($product);
        $productId = $product->toArray()['id'];
        self::assertSame('0.500000', $product->toArray()['metricRate']);
        self::assertSame($unitId, $product->toArray()['metricId']);

        $secondProduct = $this->post('/products', ['title' => 'Кабель ВВГ 3×2,5 запасной', 'metricId' => $unitId, 'metricRate' => '1'], $this->csrfHeaders());
        self::assertCreated($secondProduct);

        $filtered = $this->get('/products?title='.rawurlencode('кабель').'&metricId='.$unitId.'&itemsPerPage=100');
        self::assertOk($filtered);
        $body = $filtered->toArray();
        self::assertSame(1, $body['meta']['page']);
        self::assertSame(100, $body['meta']['perPage']);
        self::assertSame(2, $body['meta']['total']);
        self::assertSame((int)ceil($body['meta']['total'] / 100), $body['meta']['cntPages']);
        $firstItem = $body['collection'][0] ?? null;
        self::assertIsArray($firstItem);
        self::assertSame($productId, $firstItem['id']);

        $secondPage = $this->get('/products?title='.rawurlencode('кабель').'&metricId='.$unitId.'&itemsPerPage=1&page=2');
        self::assertOk($secondPage);
        self::assertSame($secondProduct->toArray()['id'], $secondPage->toArray()['collection'][0]['id']);
        self::assertSame(['page' => 2, 'perPage' => 1, 'total' => 2, 'cntPages' => 2], $secondPage->toArray()['meta']);

        $updated = $this->put('/products/'.$productId, ['title' => 'Кабель ВВГ 3×2,5 Cu', 'metricRate' => '0'], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame('0.000000', $updated->toArray()['metricRate']);

        self::assertNoContent($this->delete('/products/'.$productId, $this->csrfHeaders()));
        self::assertNotFound($this->get('/products/'.$productId));
        $blockedUnitDelete = $this->delete('/measurement-units/'.$unitId, $this->csrfHeaders());
        self::assertSame(409, $blockedUnitDelete->getStatusCode());
        self::assertSame('unit_in_use', $blockedUnitDelete->toArray(false)['type']);
    }

    public function testManualProductCreationRequiresAnExplicitRateAndViewPermission(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $response = $this->post('/products', ['title' => 'Без нормы', 'metricId' => '1'], $this->csrfHeaders());
        self::assertUnprocessable($response);

        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));
        self::assertForbidden($this->get('/products'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }
}
