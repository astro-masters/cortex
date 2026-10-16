<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Catalog;

use Cortex\Module\Catalog\Api\Dto\ProductRequest;
use Cortex\Module\Catalog\Api\Dto\ProductUpdateRequest;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\ProductManager;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use Symfony\Component\HttpFoundation\Response;

final class ProductManagerTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testCreatesProductWithCanonicalRateAndRejectsDuplicateNameAcrossUnits(): void
    {
        [$actor, $piece, $meter] = $this->catalogFixture();
        $manager = $this->manager();
        $product = $manager->create(new ProductRequest("  КАБЕЛЬ\u{00A0}ВВГ  ", (string)$piece->getId(), '0.5'), $actor);

        self::assertSame('0.500000', $product->getMetricRate());
        self::assertSame('кабель ввг', $product->getNormalizedTitle());

        try {
            $manager->create(new ProductRequest('Кабель ВВГ', (string)$meter->getId(), '1'), $actor);
            self::fail('Одинаковое название не должно создавать товар с другой размерностью.');
        } catch (CatalogException $exception) {
            self::assertSame(Response::HTTP_CONFLICT, $exception->getStatus());
            self::assertSame('product_unit_conflict', $exception->getType());
        }
    }

    /** @return array{User, MeasurementUnit, MeasurementUnit} */
    private function catalogFixture(): array
    {
        $actor = new User(
            'catalog-'.bin2hex(random_bytes(4)).'@example.test',
            '+7'.random_int(9000000000, 9999999999),
            'hash',
            'Тестовый пользователь',
            'Кладовщик'
        );
        $piece = new MeasurementUnit('piece-'.bin2hex(random_bytes(3)), 'шт', $actor);
        $meter = new MeasurementUnit('meter-'.bin2hex(random_bytes(3)), 'м', $actor);
        $this->em()->persist($actor);
        $this->em()->persist($piece);
        $this->em()->persist($meter);
        $this->em()->flush();

        return [$actor, $piece, $meter];
    }

    private function manager(): ProductManager
    {
        $service = static::getContainer()->get(ProductManager::class);
        self::assertInstanceOf(ProductManager::class, $service);

        return $service;
    }

    public function testDeletedProductNameCannotBeReusedAndUnitCannotBeChanged(): void
    {
        [$actor, $piece] = $this->catalogFixture();
        $manager = $this->manager();
        $product = $manager->create(new ProductRequest('Дюбель 6 мм', (string)$piece->getId(), '0'), $actor);
        $manager->update($product, new ProductUpdateRequest('Дюбель 8 мм', '1.25'), $actor);
        self::assertSame('1.250000', $product->getMetricRate());
        $manager->delete($product, $actor);

        try {
            $manager->create(new ProductRequest('Дюбель 8 мм', (string)$piece->getId(), '1'), $actor);
            self::fail('Soft-deleted product title must remain reserved.');
        } catch (CatalogException $exception) {
            self::assertSame('catalog_product_deleted', $exception->getType());
        }
    }
}
