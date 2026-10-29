<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Project;

use Cortex\Module\Project\Infrastructure\Console\CleanContractsCommand;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpKernel\KernelInterface;

final class CleanContractsCommandTest extends TestCase
{
    public function testRejectsOtherEnvironmentsEvenWithForce(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('beginTransaction');
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('prod');
        $tester = new CommandTester(new CleanContractsCommand($connection, $kernel));

        self::assertSame(Command::FAILURE, $tester->execute(['--force' => true]));
        self::assertStringContainsString('Команда не доступна', $tester->getDisplay());
    }

    public function testRequiresConfirmationForNonInteractiveRun(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('beginTransaction');
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('dev');
        $tester = new CommandTester(new CleanContractsCommand($connection, $kernel));

        self::assertSame(Command::FAILURE, $tester->execute([], ['interactive' => false]));
    }

    public function testRejectsActiveImportsAndRollsBack(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');
        $connection->expects(self::never())->method('commit');
        $connection->method('fetchOne')->willReturn(1);
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('dev');
        $tester = new CommandTester(new CleanContractsCommand($connection, $kernel));

        self::assertSame(Command::FAILURE, $tester->execute(['--force' => true]));
        self::assertStringContainsString('незавершённые импорты', $tester->getDisplay());
    }
}
