<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\BackgroundTask;

use Cortex\Module\BackgroundTask\Application\Message\QueueProbeMessage;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskLifecycle;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskAttemptState;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\BackgroundTask\Infrastructure\Messenger\TrackedTaskMiddleware;
use Cortex\Shared\Application\Task\TaskFailedException;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Uid\Uuid;

final class TrackedTaskMiddlewareTest extends FeatureTestCase
{
    use DatabaseTransactions;

    public function testDuplicateDeliveryDoesNotInvokeHandlerTwice(): void
    {
        [$task, $envelope] = $this->createQueuedTask();
        $handler = new class implements MiddlewareInterface {
            public int $calls = 0;

            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                ++$this->calls;

                return $envelope;
            }
        };
        $stack = $this->stack($handler);
        $middleware = $this->service(TrackedTaskMiddleware::class);

        $middleware->handle($envelope, $stack);
        $middleware->handle($envelope, $stack);

        self::assertSame(1, $handler->calls);
        self::assertSame(BackgroundTaskState::Succeeded, $task->getState());
        self::assertSame(BackgroundTaskAttemptState::Succeeded, $task->getAttempts()->first()->getState());
    }

    /** @return array{BackgroundTask, Envelope} */
    private function createQueuedTask(): array
    {
        $tasks = $this->service(BackgroundTaskManager::class);
        $task = $tasks->create('estimate.import', ConfirmationMode::Required);
        $message = new QueueProbeMessage($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122());
        $tasks->enqueue($task, $message);
        $this->service(EntityManagerInterface::class)->flush();

        return [$task, new Envelope($message, [new ReceivedStamp('async_internal')])];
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

    private function stack(MiddlewareInterface $handler): StackInterface
    {
        return new class($handler) implements StackInterface {
            public function __construct(private readonly MiddlewareInterface $handler)
            {
            }

            public function next(): MiddlewareInterface
            {
                return $this->handler;
            }
        };
    }

    private function middleware(): TrackedTaskMiddleware
    {
        return new TrackedTaskMiddleware($this->service(BackgroundTaskLifecycle::class), new NullLogger());
    }

    public function testKnownFailureStoresPublicError(): void
    {
        [$task, $envelope] = $this->createQueuedTask();
        $handler = new class implements MiddlewareInterface {
            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                throw new TaskFailedException('file_invalid', 'Файл повреждён.');
            }
        };

        try {
            $this->middleware()->handle($envelope, $this->stack($handler));
            self::fail('Ожидалось исключение обработчика.');
        } catch (TaskFailedException) {
        }

        self::assertSame(BackgroundTaskState::Failed, $task->getState());
        self::assertSame('file_invalid', $task->getErrorCode());
        self::assertSame('Файл повреждён.', $task->getErrorMessage());
        self::assertSame(BackgroundTaskAttemptState::Failed, $task->getAttempts()->first()->getState());
    }

    public function testWaitingForConfirmationIsNotCompletedByMiddleware(): void
    {
        [$task, $envelope] = $this->createQueuedTask();
        $handler = new class($task) implements MiddlewareInterface {
            public function __construct(private readonly BackgroundTask $task)
            {
            }

            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                $this->task->waitForUser('waiting_confirmation', 'estimate.import.waiting_confirmation', []);

                return $envelope;
            }
        };

        $this->service(TrackedTaskMiddleware::class)->handle($envelope, $this->stack($handler));

        self::assertSame(BackgroundTaskState::WaitingUser, $task->getState());
        self::assertSame(BackgroundTaskAttemptState::Succeeded, $task->getAttempts()->first()->getState());
    }

    public function testUnexpectedFailureDoesNotExposeInternalMessage(): void
    {
        [$task, $envelope] = $this->createQueuedTask();
        $handler = new class implements MiddlewareInterface {
            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                throw new RuntimeException('Пароль к хранилищу: не для журнала задач.');
            }
        };

        try {
            $this->middleware()->handle($envelope, $this->stack($handler));
            self::fail('Ожидалось исключение обработчика.');
        } catch (RuntimeException) {
        }

        self::assertSame('background_task_internal_error', $task->getErrorCode());
        self::assertSame('Внутренняя ошибка обработки фоновой задачи.', $task->getErrorMessage());
    }
}
