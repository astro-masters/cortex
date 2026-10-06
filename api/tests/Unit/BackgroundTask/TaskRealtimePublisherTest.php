<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\BackgroundTask;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

final class TaskRealtimePublisherTest extends TestCase
{
    public function testPublishesPrivateTaskSnapshot(): void
    {
        $task = new BackgroundTask('estimate.import', ConfirmationMode::Required);
        $task->start();
        $task->reportProgress('reading_rows', 25, 100, 'rows', 'estimate.import.reading_rows', ['sheet' => 'Смета']);
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::once())
            ->method('publish')
            ->willReturnCallback(function (Update $update) use ($task): string {
                self::assertSame(['https://api.cortex.local/background-tasks/'.$task->getId()->toRfc4122()], $update->getTopics());
                self::assertTrue($update->isPrivate());
                self::assertSame('background-task.updated', $update->getType());
                self::assertSame([
                    'taskId' => $task->getId()->toRfc4122(),
                    'version' => 1,
                    'state' => 'running',
                    'stage' => 'reading_rows',
                    'current' => 25,
                    'total' => 100,
                    'unit' => 'rows',
                    'messageCode' => 'estimate.import.reading_rows',
                    'messageParameters' => ['sheet' => 'Смета'],
                    'errorCode' => null,
                ], json_decode($update->getData(), true, 512, JSON_THROW_ON_ERROR));

                return 'event-id';
            });

        (new TaskRealtimePublisher($hub, new NullLogger(), 'https://api.cortex.local/background-tasks'))->publish($task);
    }
}
