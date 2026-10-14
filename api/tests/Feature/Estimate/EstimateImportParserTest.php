<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Estimate;

use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\MeasurementUnitManager;
use Cortex\Module\Catalog\Application\Service\ProductManager;
use Cortex\Module\Catalog\Application\Service\ProductNameNormalizer;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Api\Dto\EstimateImportCatalogResolutionRequest;
use Cortex\Module\Estimate\Application\Service\EstimateImportCatalogResolutionManager;
use Cortex\Module\Estimate\Application\Service\EstimateImportParser;
use Cortex\Module\Estimate\Application\Service\EstimateImportPublicationService;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportIssue;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionProduct;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionWork;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Work\Domain\Entity\WorkItem;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\Uid\Uuid;

final class EstimateImportParserTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testBuildsHierarchyRecalculatesSumsAndPreservesExternalCode(): void
    {
        $user = new User('estimate-parser@example.test', '+79990000001', 'hash', 'Тестовый пользователь', 'Инженер');
        $unit = new MeasurementUnit('piece-test', 'шт', $user);
        $this->em()->persist($user);
        $this->em()->persist($unit);
        $this->em()->persist(new MeasurementUnitAlias($unit, 'шт'));
        $contract = new Contract('Д-001', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('a', 64), 'Тестовая смета', $user, $contract);
        $import->assignTask(Uuid::v7());
        $this->em()->persist($contract->getCustomer());
        $this->em()->persist($contract);
        $this->em()->persist($import);
        $this->em()->flush();

        $path = $this->workbook();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {
            });
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }

        self::assertSame(EstimateImportState::PreviewReady, $import->getState());
        self::assertSame(3, $import->getRowsCount());
        self::assertSame(0, $import->getErrorsCount());
        self::assertSame(1, $import->getWarningsCount());
        $rows = $this->repo(EstimateImportRow::class)->findBy(['import' => $import], ['sortOrder' => 'ASC']);
        self::assertCount(3, $rows);
        self::assertSame('36.00', $rows[0]->getTotal());
        self::assertSame('1.1*', $rows[1]->getExternalCode());
        self::assertSame($rows[0], $rows[1]->getParent());
        self::assertSame($rows[1], $rows[2]->getParent());
        self::assertSame('36.00', $rows[1]->getTotal());
        self::assertSame('по норме', $rows[2]->getAccountMethod());
        self::assertTrue($rows[2]->isNominalMaterial());
        self::assertSame('1.500000', $rows[2]->getMetricRate());
        self::assertSame('new', $rows[2]->getCatalogProductStatus());
        self::assertCount(0, $this->repo(Product::class)->findAll(), 'Предпросмотр не создаёт товар каталога.');

        $import->markPublishing();
        $this->em()->flush();
        $this->service(EstimateImportPublicationService::class)->publish($import);
        self::assertNotNull($import->getEstimate());
        self::assertCount(1, $this->repo(EstimateVersion::class)->findAll());
        self::assertCount(3, $this->repo(EstimatePosition::class)->findAll());
        self::assertCount(1, $this->repo(Product::class)->findAll());
        self::assertCount(1, $this->repo(WorkItem::class)->findAll());
        self::assertCount(1, $this->repo(EstimatePositionProduct::class)->findAll());
        self::assertCount(1, $this->repo(EstimatePositionWork::class)->findAll());
        $this->service(EstimateImportPublicationService::class)->publish($import);
        self::assertCount(1, $this->repo(EstimateVersion::class)->findAll(), 'Повтор публикации не создаёт новую версию.');
        self::assertCount(1, $this->repo(WorkItem::class)->findAll(), 'Повтор публикации не создаёт повторную работу.');
        $positions = $this->repo(EstimatePosition::class)->findBy([], ['sortOrder' => 'ASC']);
        self::assertSame('10', $positions[1]->getExecutionUnitPrice());
        self::assertSame('8', $positions[1]->getAuxiliaryMaterialsUnitPrice());
        self::assertNull($positions[1]->getAccountMethod());

        $product = $this->repo(Product::class)->findOneBy(['normalizedTitle' => 'материал']);
        self::assertInstanceOf(Product::class, $product);
        try {
            $this->service(ProductManager::class)->delete($product, $user);
            self::fail('Нельзя удалять товар, связанный со сметной позицией.');
        } catch (CatalogException $exception) {
            self::assertSame('product_in_use', $exception->getType());
        }
    }

    private function workbook(string $unitTitle = 'шт', string $nominalMarker = 'x'): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('РСС');
        $sheet->fromArray(['№ пп', 'Код', 'Наименование работ'], null, 'A7');
        $sheet->fromArray(['1', 'Г', 'Группа'], null, 'A9');
        $sheet->fromArray(['1.1*', 'Р', 'Работа', 'шт', null, null, null, '2', '10', '8', null, '20', '16', '35'], null, 'A10');
        $sheet->fromArray(['1.1.1*', 'Х', 'Материал', $unitTitle, 'по норме', $nominalMarker, '1.5', '2', '5', null, null, '10', '0', '10'], null, 'A11');
        $path = tempnam(sys_get_temp_dir(), 'estimate-');
        self::assertNotFalse($path);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    /** @template T of object
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    public function testRepeatedMaterialRowsShareOneCatalogProductButKeepSeparateLinks(): void
    {
        $user = new User(
            'estimate-dedupe-'.bin2hex(random_bytes(4)).'@example.test',
            '+7'.random_int(9000000000, 9999999999),
            'hash',
            'Тестовый пользователь',
            'Инженер'
        );
        $unit = new MeasurementUnit('dedupe-'.bin2hex(random_bytes(3)), 'шт', $user);
        $contract = new Contract('Д-DED-'.bin2hex(random_bytes(3)), 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), hash('sha256', random_bytes(16)), 'Повтор материала', $user, $contract);
        $import->assignTask(Uuid::v7());
        $this->em()->persist($user);
        $this->em()->persist($unit);
        $this->em()->persist(new MeasurementUnitAlias($unit, 'шт'));
        $this->em()->persist($contract->getCustomer());
        $this->em()->persist($contract);
        $this->em()->persist($import);
        $this->em()->flush();

        $path = $this->workbook();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {
            });
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }
        $staging = $this->repo(EstimateImportRow::class)->findBy(['import' => $import], ['sortOrder' => 'ASC']);
        $workRow = $staging[1] ?? null;
        self::assertInstanceOf(EstimateImportRow::class, $workRow);
        $duplicate = new EstimateImportRow(
            $import,
            $workRow,
            12,
            4,
            EstimateImportRowType::Material,
            '1.1.2',
            'Материал',
            'шт',
            '1.0000',
            '5.00',
            null,
            '5.00',
            '0.00',
            '5.00',
            null,
            null,
            false,
            '1.500000'
        );
        $duplicate->setCatalogResolution('new', $unit->getId(), null, null, null);
        $this->em()->persist($duplicate);
        $import->markPreviewReady(4, 0, $import->getWarningsCount());
        $this->em()->flush();
        $import->markPublishing();
        $this->em()->flush();
        $this->service(EstimateImportPublicationService::class)->publish($import);

        self::assertCount(1, $this->repo(Product::class)->findAll());
        self::assertCount(1, $this->repo(WorkItem::class)->findAll());
        self::assertCount(2, $this->repo(EstimatePositionProduct::class)->findAll());
        self::assertCount(1, $this->repo(EstimatePositionWork::class)->findAll());
        try {
            $this->service(MeasurementUnitManager::class)->delete($unit, $user);
            self::fail('Нельзя удалять единицу измерения, используемую работой.');
        } catch (CatalogException $exception) {
            self::assertSame('unit_in_use', $exception->getType());
        }
    }

    public function testUnknownNominalMarkerAndCatalogUnitAreBlockingIssues(): void
    {
        $user = new User(
            'estimate-errors-'.bin2hex(random_bytes(4)).'@example.test',
            '+7'.random_int(9000000000, 9999999999),
            'hash',
            'Тестовый пользователь',
            'Инженер'
        );
        $contract = new Contract('Д-ERR', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('b', 64), 'Тест ошибок каталога', $user, $contract);
        $import->assignTask(Uuid::v7());
        $this->em()->persist($user);
        $this->em()->persist($contract->getCustomer());
        $this->em()->persist($contract);
        $this->em()->persist($import);
        $this->em()->flush();

        $path = $this->workbook('неизвестная единица', 'да');
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {
            });
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }

        self::assertSame(3, $import->getErrorsCount());
        $row = $this->repo(EstimateImportRow::class)->findOneBy(['import' => $import, 'type' => EstimateImportRowType::Material]);
        self::assertInstanceOf(EstimateImportRow::class, $row);
        self::assertSame('unit_unknown', $row->getCatalogProductStatus());
        $codes = array_map(static fn(EstimateImportIssue $issue): string => $issue->getCode(),
            $this->repo(EstimateImportIssue::class)->findBy(['import' => $import]));
        self::assertContains('estimate_import_nominal_marker_invalid', $codes);
        self::assertContains('catalog_unit_unknown', $codes);
    }

    public function testImportRateConflictCanUseTheCurrentCatalogRateWithoutChangingSourceValue(): void
    {
        $user = new User(
            'estimate-resolution-'.bin2hex(random_bytes(4)).'@example.test',
            '+7'.random_int(9000000000, 9999999999),
            'hash',
            'Тестовый пользователь',
            'Инженер'
        );
        $unit = new MeasurementUnit('piece-resolution-'.bin2hex(random_bytes(3)), 'шт', $user);
        $normalizer = $this->service(ProductNameNormalizer::class);
        $product = new Product(
            'Материал',
            $normalizer->normalize('Материал'),
            $normalizer->identityKey($normalizer->normalize('Материал')),
            $unit,
            '1.000000',
            $user
        );
        $contract = new Contract('Д-RES', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('c', 64), 'Тест разрешения нормы', $user, $contract);
        $import->assignTask(Uuid::v7());
        $this->em()->persist($user);
        $this->em()->persist($unit);
        $this->em()->persist(new MeasurementUnitAlias($unit, 'шт'));
        $this->em()->persist($product);
        $this->em()->persist($contract->getCustomer());
        $this->em()->persist($contract);
        $this->em()->persist($import);
        $this->em()->flush();

        $path = $this->workbook();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {
            });
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }

        $row = $this->repo(EstimateImportRow::class)->findOneBy(['import' => $import, 'type' => EstimateImportRowType::Material]);
        self::assertInstanceOf(EstimateImportRow::class, $row);
        self::assertSame('conflict', $row->getCatalogProductStatus());
        self::assertSame('metric_rate_conflict', $row->getCatalogProductReason());
        self::assertSame(1, $import->getErrorsCount());

        $resolution = $this->service(CatalogProductResolutionInterface::class)->resolve('Материал', 'шт', '1.500000');
        $request = new EstimateImportCatalogResolutionRequest(
            (string)$row->getId(),
            'use_catalog_rate',
            $resolution->productId,
            $resolution->unitId,
            $resolution->catalogMetricRate,
        );
        $this->service(EstimateImportCatalogResolutionManager::class)->resolve($import, $request, $user, false);

        self::assertSame(0, $import->getErrorsCount());
        self::assertSame('matched', $row->getCatalogProductStatus());
        self::assertSame('1.500000', $row->getMetricRate());
        self::assertSame('1.000000', $row->getCatalogTargetMetricRate());
        self::assertSame('1.000000', $product->getMetricRate());
    }
}
