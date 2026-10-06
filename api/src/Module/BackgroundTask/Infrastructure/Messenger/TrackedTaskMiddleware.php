<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Messenger;

use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskLifecycle;
use Cortex\Shared\Application\Message\TaskAwareMessageInterface;
use Cortex\Shared\Application\Task\TaskFailedException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Throwable;

final readonly class TrackedTaskMiddleware implements MiddlewareInterface
{
    public function __construct(
        private BackgroundTaskLifecycle $lifecycle,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        if (!$message instanceof TaskAwareMessageInterface || $envelope->last(ReceivedStamp::class) === null) {
            return $stack->next()->handle($envelope, $stack);
        }
        if (!$this->lifecycle->start($message)) {
            return $envelope;
        }

        try {
            $handled = $stack->next()->handle($envelope, $stack);
            $this->lifecycle->complete($message);

            return $handled;
        } catch (Throwable $exception) {
            $this->logger->error('Обработка фоновой задачи завершилась с ошибкой.', [
                'taskId' => $message->taskId(),
                'messageId' => $message->messageId(),
                'exception' => $exception,
            ]);
            try {
                $this->lifecycle->fail(
                    $message,
                    $exception instanceof TaskFailedException
                        ? $exception->getErrorCode()
                        : 'background_task_internal_error',
                    $exception instanceof TaskFailedException
                        ? $exception->getPublicMessage()
                        : 'Внутренняя ошибка обработки фоновой задачи.',
                );
            } catch (Throwable $lifecycleException) {
                $this->logger->critical('Не удалось зафиксировать ошибку фоновой задачи.', [
                    'taskId' => $message->taskId(),
                    'exception' => $lifecycleException,
                ]);
            }

            throw $exception;
        }
    }
}
