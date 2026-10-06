<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Console;

use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\info;

#[AsCommand(name: 'identity:rbac:sync', description: 'Синхронизировать системные роли и разрешения')]
final class SyncRbacCommand extends Command
{
    public function __construct(private readonly PermissionRegistry $permissions)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->permissions->synchronize();
        info('Системные роли и разрешения синхронизированы.');

        return self::SUCCESS;
    }
}
