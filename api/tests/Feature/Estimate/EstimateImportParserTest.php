<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Estimate;

use Cortex\Module\Estimate\Application\Service\EstimateImportParser;
use Cortex\Module\Estimate\Application\Service\EstimateImportPublicationService;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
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
        $contract = new Contract('Д-001', 'Москва', null, null, $user, $user, new Customer('Заказчик', $user));
        $import = new EstimateImport(null, Uuid::v7(), str_repeat('a', 64), 'Тестовая смета', $user, $contract);
        $import->assignTask(Uuid::v7());
        $this->em()->persist($user);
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

        $import->markPublishing();
        $this->service(EstimateImportPublicationService::class)->publish($import);
        self::assertNotNull($import->getEstimate());
        self::assertCount(1, $this->repo(EstimateVersion::class)->findAll());
        self::assertCount(3, $this->repo(EstimatePosition::class)->findAll());
    }

    private function workbook(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('РСС');
        $sheet->fromArray(['№ пп', 'Код', 'Наименование работ'], null, 'A7');
        $sheet->fromArray(['1', 'Г', 'Группа'], null, 'A9');
        $sheet->fromArray(['1.1*', 'Р', 'Работа', 'шт', null, null, null, '2', '10', '8', null, '20', '16', '35'], null, 'A10');
        $sheet->fromArray(['1.1.1*', 'Х', 'Материал', 'шт', null, null, null, '2', '5', null, null, '10', '0', '10'], null, 'A11');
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
}
