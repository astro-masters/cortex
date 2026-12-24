<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Estimate;

use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\MeasurementUnitManager;
use Cortex\Module\Catalog\Application\Service\ProductNameNormalizer;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimateImportRowRequest;
use Cortex\Module\Estimate\Api\Dto\EstimateImportCatalogResolutionRequest;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportCatalogResolutionManager;
use Cortex\Module\Estimate\Application\Service\EstimateImportRowEditor;
use Cortex\Module\Estimate\Application\Service\EstimateImportPreviewNormalizer;
use Cortex\Module\Estimate\Application\Service\EstimateImportPreviewTotals;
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

    public function testMalformedAmountsBecomePreviewIssuesInsteadOfAbortingImport(): void
    {
        $user = new User('estimate-invalid-values@example.test', '+79990000006', 'hash', 'Тестовый пользователь', 'Инженер');
        $contract = new Contract('Д-INVALID-VALUES', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('9', 64), 'Смета с неверными суммами', $user, $contract);
        $import->assignTask(Uuid::v7());
        foreach ([$user, $contract->getCustomer(), $contract, $import] as $entity) {
            $this->em()->persist($entity);
        }
        $this->em()->flush();

        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->setTitle('РСС');
        $sheet->getActiveSheet()->fromArray(['№ пп', 'Код', 'Наименование работ'], null, 'A7');
        $sheet->getActiveSheet()->fromArray(['1', 'Г', 'Группа'], null, 'A9');
        $sheet->getActiveSheet()->fromArray(['1.1', 'Р', 'Работа', 'шт', null, null, null, 'не число', '10', '8'], null, 'A10');
        $path = tempnam(sys_get_temp_dir(), 'estimate-invalid-');
        self::assertNotFalse($path);
        (new Xlsx($sheet))->save($path);
        $sheet->disconnectWorksheets();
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
        self::assertSame(2, $import->getRowsCount());
        self::assertSame(1, $import->getErrorsCount());
        $row = $this->repo(EstimateImportRow::class)->findOneBy(['import' => $import, 'type' => EstimateImportRowType::Work]);
        self::assertInstanceOf(EstimateImportRow::class, $row);
        self::assertNull($row->getTotal());
        $issues = $this->repo(EstimateImportIssue::class)->findBy(['import' => $import]);
        self::assertCount(1, $issues);
        self::assertSame('estimate_import_decimal_required', $issues[0]->getCode());
    }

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
        self::assertSame('35.00', $rows[1]->getTotal());
        self::assertSame('по норме', $rows[2]->getAccountMethod());
        self::assertTrue($rows[2]->isNominalMaterial());
        self::assertSame('1.500000', $rows[2]->getMetricRate());
        self::assertNull($rows[2]->getCatalogProductStatus());
        self::assertCount(0, $this->repo(Product::class)->findAll(), 'Предпросмотр не создаёт товар каталога.');

        $import->markPublishing();
        $this->em()->flush();
        $this->service(EstimateImportPublicationService::class)->publish($import);
        self::assertNotNull($import->getEstimate());
        self::assertCount(1, $this->repo(EstimateVersion::class)->findAll());
        self::assertCount(3, $this->repo(EstimatePosition::class)->findAll());
        self::assertCount(0, $this->repo(Product::class)->findAll());
        self::assertCount(1, $this->repo(WorkItem::class)->findAll());
        self::assertCount(0, $this->repo(EstimatePositionProduct::class)->findAll());
        self::assertCount(1, $this->repo(EstimatePositionWork::class)->findAll());
        $this->service(EstimateImportPublicationService::class)->publish($import);
        self::assertCount(1, $this->repo(EstimateVersion::class)->findAll(), 'Повтор публикации не создаёт новую версию.');
        self::assertCount(1, $this->repo(WorkItem::class)->findAll(), 'Повтор публикации не создаёт повторную работу.');
        $positions = $this->repo(EstimatePosition::class)->findBy([], ['sortOrder' => 'ASC']);
        self::assertSame('10', $positions[1]->getExecutionUnitPrice());
        self::assertSame('8', $positions[1]->getAuxiliaryMaterialsUnitPrice());
        self::assertNull($positions[1]->getAccountMethod());


    }

    public function testPreviewEditRecalculatesTotalsAndClearsRowIssues(): void
    {
        $user = new User('estimate-edit@example.test', '+79990000002', 'hash', 'Тестовый пользователь', 'Инженер');
        $unit = new MeasurementUnit('edit-unit', 'шт', $user);
        $contract = new Contract('Д-EDIT', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('d', 64), 'Смета', $user, $contract);
        $import->assignTask(Uuid::v7());
        foreach ([$user, $unit, new MeasurementUnitAlias($unit, 'шт'), $contract->getCustomer(), $contract, $import] as $entity) $this->em()->persist($entity);
        $this->em()->flush();
        $path = $this->workbook();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {});
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }
        $rows = $this->repo(EstimateImportRow::class)->findBy(['import' => $import], ['sortOrder' => 'ASC']);
        self::assertSame(1, $import->getWarningsCount());
        $this->service(EstimateImportPreviewNormalizer::class)->refresh($import);
        self::assertSame(1, $import->getWarningsCount());
        $issue = $this->repo(EstimateImportIssue::class)->findOneBy(['import' => $import]);
        self::assertInstanceOf(EstimateImportIssue::class, $issue);
        self::assertSame('35.00', $issue->getParameters()['source']);
        self::assertSame('36.00', $issue->getParameters()['calculated']);
        $this->service(EstimateImportRowEditor::class)->update($import, (string)$rows[1]->getId(), new UpdateEstimateImportRowRequest(
            externalCode: '1.1*', name: 'Работа', unit: 'шт', quantity: '3', materialUnitPrice: '10', workUnitPrice: '8', parentId: (string)$rows[0]->getId()
        ));
        self::assertSame('54.00', $rows[1]->getTotal());
        self::assertSame('54.00', $rows[0]->getTotal());
        self::assertSame(0, $import->getWarningsCount());
        self::assertCount(0, $this->repo(EstimateImportIssue::class)->findBy(['import' => $import]));
        $this->service(EstimateImportRowEditor::class)->update($import, (string)$rows[1]->getId(), new UpdateEstimateImportRowRequest(
            externalCode: '1.1*', name: 'Работа', unit: 'шт', quantity: '0.463', materialUnitPrice: '3', workUnitPrice: '0', parentId: (string)$rows[0]->getId()
        ));
        self::assertSame('1.39', $rows[1]->getTotal());
        self::assertSame('1.39', $rows[0]->getTotal());

        $this->em()->persist(new EstimateImportIssue($import, $rows[2]->getExcelRow(), 'G', \Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity::Error, 'catalog_metric_rate_conflict'));
        $this->em()->persist(new EstimateImportIssue($import, $rows[1]->getExcelRow(), 'D', \Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity::Error, 'catalog_unit_unknown'));
        $import->markPreviewReady(3, 2, 0);
        $this->em()->flush();
        $manager = $this->service(EstimateImportCatalogResolutionManager::class);
        try {
            $manager->resolve($import, new EstimateImportCatalogResolutionRequest((string) $rows[2]->getId(), 'update_catalog_rate'));
            self::fail('Изменение нормы каталога из импорта должно быть запрещено.');
        } catch (EstimateException $exception) {
            self::assertSame('estimate_catalog_resolution_not_required', $exception->getErrorCode());
        }
        $manager->resolve($import, new EstimateImportCatalogResolutionRequest((string) $rows[2]->getId()));
        self::assertSame(1, $import->getErrorsCount());
        $remaining = $this->repo(EstimateImportIssue::class)->findBy(['import' => $import]);
        self::assertCount(1, $remaining);
        self::assertSame('catalog_unit_unknown', $remaining[0]->getCode());
    }

    public function testFileAmountsArePreservedThroughPreviewEditAndPublication(): void
    {
        $user = new User('estimate-rounding@example.test', '+79990000004', 'hash', 'Тестовый пользователь', 'Инженер');
        $unit = new MeasurementUnit('round-unit', 'шт', $user);
        $contract = new Contract('Д-ROUND', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('f', 64), 'Смета', $user, $contract);
        $import->assignTask(Uuid::v7());
        foreach ([$user, $unit, new MeasurementUnitAlias($unit, 'шт'), $contract->getCustomer(), $contract, $import] as $entity) $this->em()->persist($entity);
        $this->em()->flush();
        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->setTitle('РСС');
        $sheet->getActiveSheet()->fromArray(['№ пп', 'Код', 'Наименование работ'], null, 'A7');
        $sheet->getActiveSheet()->fromArray(['1', 'Г', 'Группа'], null, 'A9');
        $sheet->getActiveSheet()->fromArray(['1.1', 'Р', 'Работа', 'шт', null, null, null, '1', '1', '0', null, '1', '0', '1'], null, 'A10');
        $sheet->getActiveSheet()->fromArray(['1.1.1', 'Х', 'Кабель', 'шт', null, null, null, '1318.5', '357.21', null, null, '470981.38', '0', '470981.38'], null, 'A11');
        $sheet->getActiveSheet()->fromArray(['1.1.2', 'Х', 'Кабель 2', 'шт', null, null, null, '1183.6', '583.13', null, null, '690192.67', '0', '690192.67'], null, 'A12');
        $path = tempnam(sys_get_temp_dir(), 'estimate-');
        self::assertNotFalse($path);
        (new Xlsx($sheet))->save($path);
        $sheet->disconnectWorksheets();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {});
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }
        $rows = $this->repo(EstimateImportRow::class)->findBy(['import' => $import], ['sortOrder' => 'ASC']);
        self::assertSame('470981.38', $rows[2]->getTotal());
        self::assertSame('690192.67', $rows[3]->getTotal());
        self::assertSame(2, $import->getWarningsCount());
        // Замечания созданного ранее предпросмотра должны быть пересчитаны.
        foreach ($this->repo(EstimateImportIssue::class)->findBy(['import' => $import]) as $issue) {
            $this->em()->remove($issue);
        }
        foreach (['L', 'N'] as $column) {
            $this->em()->persist(new EstimateImportIssue($import, 11, $column, \Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity::Warning, 'estimate_import_total_recalculated', ['source' => '470981.38', 'calculated' => '470981.39']));
        }
        foreach (['L', 'N'] as $column) {
            $this->em()->persist(new EstimateImportIssue($import, 12, $column, \Cortex\Module\Estimate\Domain\Enum\EstimateImportIssueSeverity::Warning, 'estimate_import_total_recalculated', ['source' => '690192.67', 'calculated' => '690192.66']));
        }
        $import->markPreviewReady(4, 0, 4);
        // Ранее разобранный предпросмотр хранил пересчитанную сумму.
        $rows[2]->setCalculatedTotals('470981.39', '0.00', '470981.39');
        $rows[3]->setCalculatedTotals('690192.66', '0.00', '690192.66');
        $this->em()->flush();
        $this->service(EstimateImportPreviewNormalizer::class)->refresh($import);
        self::assertSame('470981.38', $rows[2]->getMaterialTotal());
        self::assertSame('470981.38', $rows[2]->getTotal());
        self::assertSame('690192.67', $rows[3]->getTotal());
        self::assertSame(2, $import->getWarningsCount());
        $this->service(EstimateImportRowEditor::class)->update($import, (string)$rows[2]->getId(), new UpdateEstimateImportRowRequest(
            externalCode: '1.1.1', name: 'Кабель уточнённый', unit: 'шт', quantity: '1318.5', materialUnitPrice: '357.21', parentId: (string)$rows[1]->getId()
        ));
        self::assertSame('470981.38', $rows[2]->getTotal());
        self::assertSame(2, $import->getWarningsCount());
        $import->markPublishing();
        $this->em()->flush();
        $this->service(EstimateImportPublicationService::class)->publish($import);
        $positions = $this->repo(EstimatePosition::class)->findBy([], ['sortOrder' => 'ASC']);
        self::assertSame('470981.38', $positions[2]->getTotal());
        $positions[2]->update('Переименованный кабель', 'шт', '1318.5000', '357.21', '0.00', null);
        self::assertSame('470981.38', $positions[2]->getTotal());
        $positions[2]->update('Кабель', 'шт', '0.463', '3.00', '0.00', null);
        self::assertSame('1.39', $positions[2]->getTotal());
    }

    public function testRowsWithMissingParentAndCodeRemainEditable(): void
    {
        $user = new User('estimate-orphan@example.test', '+79990000003', 'hash', 'Тестовый пользователь', 'Инженер');
        $unit = new MeasurementUnit('orphan-unit', 'шт', $user);
        $contract = new Contract('Д-ORPHAN', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('e', 64), 'Смета', $user, $contract);
        $import->assignTask(Uuid::v7());
        foreach ([$user, $unit, new MeasurementUnitAlias($unit, 'шт'), $contract->getCustomer(), $contract, $import] as $entity) $this->em()->persist($entity);
        $this->em()->flush();
        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->setTitle('РСС');
        $sheet->getActiveSheet()->fromArray(['№ пп', 'Код', 'Наименование работ'], null, 'A7');
        $sheet->getActiveSheet()->fromArray(['', 'Р', 'Работа', 'шт', null, null, null, '2', '10', '8'], null, 'A9');
        $path = tempnam(sys_get_temp_dir(), 'estimate-');
        self::assertNotFalse($path);
        (new Xlsx($sheet))->save($path);
        $sheet->disconnectWorksheets();
        $stream = fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            $this->service(EstimateImportParser::class)->parse($import, $stream, static function (): void {});
            $this->em()->flush();
        } finally {
            fclose($stream);
            unlink($path);
        }
        self::assertSame(1, $import->getRowsCount());
        self::assertSame(2, $import->getErrorsCount());
        $row = $this->repo(EstimateImportRow::class)->findOneBy(['import' => $import]);
        self::assertInstanceOf(EstimateImportRow::class, $row);
        self::assertNull($row->getParent());
        self::assertSame('', $row->getExternalCode());
    }

    public function testGroupTotalsAreCalculatedForEachParent(): void
    {
        $user = new User('estimate-groups@example.test', '+79990000005', 'hash', 'Тестовый пользователь', 'Инженер');
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('a', 64), 'Смета', $user, null);
        $group1 = new EstimateImportRow($import, null, 9, 1, EstimateImportRowType::Group, '1', 'Группа 1', null, null, null, null, null, null, null, null);
        $work1 = new EstimateImportRow($import, $group1, 10, 2, EstimateImportRowType::Work, '1.1', 'Работа 1', null, '1', '1', '1', '10.25', '2.50', '12.75', null);
        $work2 = new EstimateImportRow($import, $group1, 11, 3, EstimateImportRowType::Work, '1.2', 'Работа 2', null, '1', '1', '1', '5.00', '0.75', '5.75', null);
        $group2 = new EstimateImportRow($import, null, 12, 4, EstimateImportRowType::Group, '2', 'Группа 2', null, null, null, null, null, null, null, null);
        $work3 = new EstimateImportRow($import, $group2, 13, 5, EstimateImportRowType::Work, '2.1', 'Работа 3', null, '1', '1', '1', '4.00', '3.00', '7.00', null);
        $group3 = new EstimateImportRow($import, null, 14, 6, EstimateImportRowType::Group, '3', 'Пустая группа', null, null, null, null, null, null, null, null);
        $this->service(EstimateImportPreviewTotals::class)->recalculateGroups([$group1, $work1, $work2, $group2, $work3, $group3]);
        self::assertSame('15.25', $group1->getMaterialTotal());
        self::assertSame('3.25', $group1->getWorkTotal());
        self::assertSame('18.50', $group1->getTotal());
        self::assertSame('7.00', $group2->getTotal());
        self::assertSame('0.00', $group3->getTotal());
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

    public function testRepeatedMaterialRowsDoNotCreateCatalogProducts(): void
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

        self::assertCount(0, $this->repo(Product::class)->findAll());
        self::assertCount(1, $this->repo(WorkItem::class)->findAll());
        self::assertCount(0, $this->repo(EstimatePositionProduct::class)->findAll());
        self::assertCount(1, $this->repo(EstimatePositionWork::class)->findAll());
        try {
            $this->service(MeasurementUnitManager::class)->delete($unit, $user);
            self::fail('Нельзя удалять единицу измерения, используемую работой.');
        } catch (CatalogException $exception) {
            self::assertSame('unit_in_use', $exception->getType());
        }
    }

    public function testUnknownNominalMarkerIsBlockingWithoutMaterialCatalogLookup(): void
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

        $path = $this->workbook('', 'да');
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

        self::assertSame(1, $import->getErrorsCount());
        $row = $this->repo(EstimateImportRow::class)->findOneBy(['import' => $import, 'type' => EstimateImportRowType::Material]);
        self::assertInstanceOf(EstimateImportRow::class, $row);
        self::assertNull($row->getCatalogProductStatus());
        $codes = array_map(static fn(EstimateImportIssue $issue): string => $issue->getCode(),
            $this->repo(EstimateImportIssue::class)->findBy(['import' => $import]));
        self::assertContains('estimate_import_nominal_marker_invalid', $codes);
        self::assertNotContains('catalog_unit_unknown', $codes);
    }

    public function testExistingProductIsNotMatchedOrChanged(): void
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
        self::assertNull($row->getCatalogProductStatus());
        self::assertSame(0, $import->getErrorsCount());
        self::assertSame('1.500000', $row->getMetricRate());
        self::assertSame('1.000000', $product->getMetricRate());
    }
}
