<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Console;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\text;

#[AsCommand(name: 'identity:role:create', description: 'Создать роль')]
final class CreateRoleCommand extends Command
{
    public function __construct(
        private readonly PermissionRegistry $registry,
        private readonly PermissionRepository $permissions,
        private readonly RoleManager $roles,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->isInteractive()) {
            error('Команда требует интерактивного терминала.');

            return self::INVALID;
        }

        $this->registry->synchronize();
        $options = [];
        foreach ($this->permissions->findBy([], ['module' => 'ASC', 'code' => 'ASC']) as $permission) {
            $options[$permission->getCode()] = sprintf('[%s] %s', $permission->getModule(), $permission->getName());
        }

        $code = text('Код роли', placeholder: 'ROLE_ENGINEER', required: 'Укажите код роли.');
        $name = text('Название роли', required: 'Укажите название роли.');
        /** @var list<string> $permissionCodes */
        $permissionCodes = multiselect('Разрешения', $options, scroll: 15);
        if (!confirm('Создать роль?', true)) {
            info('Создание отменено.');

            return self::SUCCESS;
        }

        try {
            $role = $this->roles->create($code, $name, $permissionCodes);
        } catch (IdentityException $exception) {
            error($exception->getMessage());

            return self::FAILURE;
        }

        info(sprintf('Роль %s создана.', $role->getCode()));

        return self::SUCCESS;
    }
}
