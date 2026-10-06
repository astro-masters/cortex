<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Console;

use Cortex\Module\BackgroundTask\Application\Message\QueueProbeMessage;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'background-task:probe', description: 'Создаёт диагностическую фоновую задачу.')]
final class ProbeBackgroundTaskCommand extends Command
{
    public function __construct(
        private readonly BackgroundTaskManager $tasks,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $task = $this->entityManager->wrapInTransaction(function (): BackgroundTask {
            $task = $this->tasks->create('system.queue_probe', ConfirmationMode::NotRequired);
            $message = new QueueProbeMessage($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122());
            $this->tasks->enqueue($task, $message);
            $this->entityManager->flush();

            return $task;
        });

        $output->writeln($task->getId()->toRfc4122());

        return Command::SUCCESS;
    }
}
