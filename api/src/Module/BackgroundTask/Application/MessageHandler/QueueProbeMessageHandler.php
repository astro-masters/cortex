<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\MessageHandler;

use Cortex\Module\BackgroundTask\Application\Message\QueueProbeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class QueueProbeMessageHandler
{
    public function __invoke(QueueProbeMessage $message): void
    {
        // Успешный вызов подтверждает прохождение сообщения через очередь и worker.
    }
}
