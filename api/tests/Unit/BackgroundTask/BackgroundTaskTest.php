<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\BackgroundTask;

use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskAttemptState;
use Cortex\Module\BackgroundTask\Domain\Enum\BackgroundTaskState;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class BackgroundTaskTest extends TestCase
{
    public function testTaskWaitsForUserWithoutCompletingBusinessProcess(): void
    {
        $task = new BackgroundTask('estimate.import', ConfirmationMode::Required);
        $attempt = $task->addAttempt(Uuid::v7());

        $task->start();
        $attempt->start();
        $task->reportProgress('reading_rows', 25, 100, 'rows', 'estimate.import.reading_rows', []);
        $task->waitForUser('waiting_confirmation', 'estimate.import.waiting_confirmation', []);
        $attempt->succeed();

        self::assertSame(BackgroundTaskState::WaitingUser, $task->getState());
        self::assertSame(BackgroundTaskAttemptState::Succeeded, $attempt->getState());
        self::assertSame(25, $task->getProgressCurrent());
        self::assertNull($task->getFinishedAt());
    }

    public function testFailedTaskCanBePreparedForManualRetry(): void
    {
        $task = new BackgroundTask('estimate.import', ConfirmationMode::Required);
        $firstAttempt = $task->addAttempt(Uuid::v7());
        $task->start();
        $firstAttempt->start();
        $task->fail('file_invalid', 'Файл повреждён.');
        $firstAttempt->fail('file_invalid', 'Файл повреждён.');

        $task->prepareRetry();
        $secondAttempt = $task->addAttempt(Uuid::v7());

        self::assertSame(BackgroundTaskState::Queued, $task->getState());
        self::assertSame(2, $secondAttempt->getNumber());
        self::assertNull($task->getErrorCode());
    }
}
