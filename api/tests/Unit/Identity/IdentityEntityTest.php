<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Identity;

use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use PHPUnit\Framework\TestCase;

final class IdentityEntityTest extends TestCase
{
    public function testUserStatusTransitionsChangeAuthVersionOnlyOnce(): void
    {
        $user = $this->user();

        $user->block();
        self::assertSame(UserStatus::Blocked, $user->getStatus());
        self::assertSame(2, $user->getAuthVersion());

        $user->block();
        self::assertSame(2, $user->getAuthVersion());

        $user->activate();
        self::assertSame(UserStatus::Active, $user->getStatus());
        self::assertSame(3, $user->getAuthVersion());

        $user->activate();
        self::assertSame(3, $user->getAuthVersion());
    }

    public function testPasswordChangeInvalidatesExistingTokens(): void
    {
        $user = $this->user();

        $user->changePassword('new-hash');

        self::assertSame('new-hash', $user->getPassword());
        self::assertSame(2, $user->getAuthVersion());
    }

    public function testRolesAndPermissionsAreReplaced(): void
    {
        $view = new Permission('user.view', 'Просмотр пользователей', 'identity');
        $update = new Permission('user.update', 'Изменение пользователей', 'identity');
        $role = new Role('ROLE_MANAGER', 'Менеджер');
        $role->replacePermissions([$view]);
        $user = $this->user();
        $user->replaceRoles([$role]);

        self::assertTrue($role->hasPermission('user.view'));
        self::assertTrue($user->hasRole('ROLE_MANAGER'));
        self::assertTrue($user->hasPermission('user.view'));

        $role->replacePermissions([$update]);

        self::assertFalse($user->hasPermission('user.view'));
        self::assertTrue($user->hasPermission('user.update'));
    }

    private function user(): User
    {
        return new User(
            'unit@example.com',
            '+79991234567',
            'password-hash',
            'Тестовый Пользователь',
            'Тестировщик',
        );
    }
}
