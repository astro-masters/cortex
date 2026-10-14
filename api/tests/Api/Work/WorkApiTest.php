<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Work;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Entity\EstimatePositionWork;
use Cortex\Module\Estimate\Domain\Entity\EstimateVersion;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Work\Domain\Entity\WorkItem;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class WorkApiTest extends IdentityApiTestCase
{
    public function testPublishedWorkIsReadableAndFilteredByVersion(): void
    {
        $actor = $this->createUser();
        self::assertOk($this->login($actor));
        $workId = $this->createPublishedWork($actor);

        $collection = $this->get('/works?itemsPerPage=10');
        self::assertOk($collection);
        $body = $collection->toArray();
        $work = $body['hydra:member'][0] ?? $body[0] ?? null;
        self::assertIsArray($work);
        self::assertSame($workId, $work['id']);
        self::assertSame('planned', $work['status']);
        self::assertSame('2.0000', $work['plannedQuantity']);
        self::assertSame('10.00', $work['executionUnitPrice']);
        self::assertSame('3.00', $work['auxiliaryMaterialsUnitPrice']);
        self::assertSame('1*', $work['positionNumber']);
        self::assertSame('Заметка сметной позиции', $work['note']);

        $detail = $this->get('/works/'.$workId);
        self::assertOk($detail);
        self::assertSame($workId, $detail->toArray()['id']);

        $filtered = $this->get('/works?estimateVersionId='.Uuid::v7()->toRfc4122());
        self::assertOk($filtered);
        self::assertSame([], $filtered->toArray()['hydra:member'] ?? $filtered->toArray());
    }

    private function createPublishedWork(User $actor): string
    {
        $entityManager = $this->entityManager();
        $unit = new MeasurementUnit('work-test-'.bin2hex(random_bytes(3)), 'шт', $actor);
        $customer = new Customer('Заказчик работ', $actor);
        $contract = new Contract('Д-'.bin2hex(random_bytes(3)), 'Москва', null, null, $actor, $actor, $customer);
        $estimate = new Estimate('Смета API');
        $estimate->assignTo($contract);
        $import = new EstimateImport($estimate, Uuid::v7(), hash('sha256', random_bytes(16)), 'Импорт API', $actor, $contract);
        $import->assignTask(Uuid::v7());
        $version = new EstimateVersion($estimate, $import, 1);
        $row = new EstimateImportRow(
            $import,
            null,
            9,
            1,
            EstimateImportRowType::Work,
            '1*',
            'Работа API',
            'шт',
            '2.0000',
            '10.00',
            '3.00',
            '20.00',
            '6.00',
            '26.00',
            'Заметка сметной позиции',
        );
        $position = new EstimatePosition($version, null, $row);
        $work = new WorkItem('Работа API', $unit, '2.0000', '10.00', '3.00', $actor);

        foreach ([$unit, $customer, $contract, $estimate, $import, $version, $row, $position, $work] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $entityManager->persist(new EstimatePositionWork($position, $work));
        $entityManager->flush();

        return (string)$work->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    public function testWorkRequiresWorkViewPermission(): void
    {
        $observer = $this->createUser(['ROLE_OBSERVER']);
        self::assertOk($this->login($observer));

        self::assertForbidden($this->get('/works'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }
}
