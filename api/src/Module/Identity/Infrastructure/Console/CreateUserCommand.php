<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Console;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[AsCommand(name: 'identity:user:create', description: 'Создать пользователя')]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly PermissionRegistry $permissions,
        private readonly RoleRepository $roles,
        private readonly UserManager $users,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->isInteractive()) {
            error('Команда требует интерактивного терминала.');

            return self::INVALID;
        }

        $this->permissions->synchronize();
        $roleOptions = [];
        foreach ($this->roles->findBy([], ['name' => 'ASC']) as $role) {
            $roleOptions[$role->getCode()] = sprintf('%s (%s)', $role->getName(), $role->getCode());
        }

        $email = text('Email', required: 'Укажите email.');
        $phone = text('Телефон', placeholder: '+79991234567', required: 'Укажите телефон.');
        $fio = text('ФИО', required: 'Укажите ФИО.');
        $workPosition = text('Должность', required: 'Укажите должность.');
        $plainPassword = password(
            'Пароль',
            required: 'Укажите пароль.',
            validate: static fn(string $value): ?string => mb_strlen($value) < 12 ? 'Не менее 12 символов.' : null
        );
        $confirmation = password('Повторите пароль', required: 'Повторите пароль.');
        if (!hash_equals($plainPassword, $confirmation)) {
            error('Пароли не совпадают.');

            return self::FAILURE;
        }
        /** @var list<string> $roleCodes */
        $roleCodes = multiselect('Роли пользователя', $roleOptions, required: 'Выберите хотя бы одну роль.');

        if (!confirm('Создать пользователя?', true)) {
            info('Создание отменено.');

            return self::SUCCESS;
        }

        try {
            $user = $this->users->create($email, $phone, $plainPassword, $fio, $workPosition, $roleCodes);
        } catch (IdentityException $exception) {
            error($exception->getMessage());

            return self::FAILURE;
        }

        info(sprintf('Пользователь %s создан.', $user->getEmail()));

        return self::SUCCESS;
    }
}
