<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\BackgroundTask;

use Carbon\CarbonImmutable;
use Cortex\Module\BackgroundTask\Application\Contract\RetryMessageFactoryInterface;
use Cortex\Module\BackgroundTask\Application\Message\QueueProbeMessage;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Application\Service\RetryBackgroundTaskService;
use Cortex\Module\BackgroundTask\Application\Service\RetryMessageFactoryRegistry;
use Cortex\Module\BackgroundTask\Application\Service\TaskProgressReporter;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskAttemptState;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\BackgroundTask\Infrastructure\Console\PublishOutboxCommand;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\OutboxMessageRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use Cortex\Module\BackgroundTask\Infrastructure\Messenger\OutboxMessageSerializer;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Symfony\Component\Uid\Uuid;

final class BackgroundTaskWorkflowTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testManualRetryAtomicallyCreatesNewAttemptAndOutboxMessage(): void
    {
        $tasks = $this->service(BackgroundTaskManager::class);
        $entityManager = $this->service(EntityManagerInterface::class);
        $outbox = $this->service(OutboxMessageRepository::class);
        $task = $tasks->create('test.import', ConfirmationMode::Required);
        $firstMessageId = Uuid::v7();
        $tasks->enqueue($task, new QueueProbeMessage($task->getId()->toRfc4122(), $firstMessageId->toRfc4122()));
        $task->fail('file_invalid', 'Файл повреждён.');
        $entityManager->flush();

        $factory = new class implements RetryMessageFactoryInterface {
            public function supports(string $taskType): bool
            {
                return $taskType === 'test.import';
            }

            public function create(BackgroundTask $task, Uuid $messageId): TaskAwareMessageInterface
            {
                return new QueueProbeMessage($task->getId()->toRfc4122(), $messageId->toRfc4122());
            }
        };
        $retry = new RetryBackgroundTaskService(
            $entityManager,
            new RetryMessageFactoryRegistry([$factory]),
            $tasks,
        );

        $retry->retry($task);

        self::assertSame(BackgroundTaskState::Queued, $task->getState());
        self::assertCount(2, $task->getAttempts());
        self::assertSame(BackgroundTaskAttemptState::Queued, $task->getAttempts()->last()->getState());
        self::assertCount(2, $outbox->findAll());
    }

    /** @template T of object
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        if (!$service instanceof $id) {
            throw new LogicException(sprintf('Сервис %s недоступен в тестовом контейнере.', $id));
        }

        return $service;
    }

    public function testRelayPublishesPendingOutboxMessageAndMarksItPublished(): void
    {
        $tasks = $this->service(BackgroundTaskManager::class);
        $entityManager = $this->service(EntityManagerInterface::class);
        $outbox = $this->service(OutboxMessageRepository::class);
        $task = $tasks->create('queue.probe', ConfirmationMode::NotRequired);
        $message = new QueueProbeMessage($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122());
        $tasks->enqueue($task, $message);
        $entityManager->flush();

        $entityManager->getConnection()->executeStatement(
            'UPDATE background_task_outbox SET available_at = :availableAt',
            [
                'availableAt' => CarbonImmutable::now('UTC')->subMinute()->format('Y-m-d H:i:s.u'),
            ],
        );
        $entityManager->clear();
        self::assertCount(1, $outbox->findPending(10));

        $sender = static::getContainer()->get('messenger.transport.async_internal');
        if (!$sender instanceof SenderInterface) {
            throw new LogicException('Транспорт очереди недоступен в тестовом контейнере.');
        }
        $command = new PublishOutboxCommand(
            $outbox,
            $this->service(OutboxMessageSerializer::class),
            $sender,
            $entityManager,
            $this->service(LoggerInterface::class),
        );
        self::assertSame(0, (new CommandTester($command))->execute([]));

        $entityManager->clear();
        $messages = $outbox->findAll();
        self::assertCount(1, $messages);
        self::assertInstanceOf(OutboxMessage::class, $messages[0]);
        self::assertNotNull($messages[0]->getPublishedAt());
        self::assertSame([], $outbox->findPending(10));
    }

    public function testProgressReporterPersistsProgressForRunningTask(): void
    {
        $task = $this->service(BackgroundTaskManager::class)->create('estimate.import', ConfirmationMode::Required);
        $task->start();
        $this->service(EntityManagerInterface::class)->flush();

        $repository = $this->em()->getRepository(BackgroundTask::class);
        if (!$repository instanceof BackgroundTaskRepository) {
            throw new LogicException('Репозиторий фоновых задач недоступен в тестовом контейнере.');
        }
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::once())->method('publish')->willReturn('event-id');
        $reporter = new TaskProgressReporter(
            $repository,
            $this->service(EntityManagerInterface::class),
            new TaskRealtimePublisher($hub, new NullLogger(), 'https://api.cortex.local/background-tasks'),
        );

        $reporter->report(
            $task->getId()->toRfc4122(),
            'reading_rows',
            25,
            100,
            'rows',
            'estimate.import.reading_rows',
            ['sheet' => 'Смета'],
        );

        self::assertSame('reading_rows', $task->getStage());
        self::assertSame(25, $task->getProgressCurrent());
        self::assertSame(100, $task->getProgressTotal());
        self::assertSame(['sheet' => 'Смета'], $task->getMessageParameters());
    }
}
