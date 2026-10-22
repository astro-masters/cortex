<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Console;

use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'identity:password-reset:cleanup', description: 'Удаляет ссылки восстановления, истёкшие более 30 дней назад.')]
final class CleanPasswordResetLinksCommand extends Command
{
    public function __construct(private readonly PasswordResetLinkRepository $links)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $cutoff = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->sub(new DateInterval('P30D'));
        $deleted = $this->links->deleteStale($cutoff);
        $output->writeln(sprintf('Удалено ссылок восстановления: %d.', $deleted));

        return Command::SUCCESS;
    }
}
