<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Identity;

use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;

final class RoleManagerTest extends IdentityFeatureTestCase
{
    public function testCreatesNormalizedRoleWithPermissions(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(4)));
        $role = $this->service(RoleManager::class)->create(
            " test_manager_{$suffix} ",
            '  Тестовый менеджер  ',
            ['role.view', 'user.view', 'role.view'],
        );

        self::assertSame("ROLE_TEST_MANAGER_{$suffix}", $role->getCode());
        self::assertSame('Тестовый менеджер', $role->getName());
        self::assertTrue($role->hasPermission('user.view'));
        self::assertCount(2, $role->getPermissions());
    }

    public function testRejectsDuplicateRoleCode(): void
    {
        $manager = $this->service(RoleManager::class);
        $roleCode = 'ROLE_DUPLICATE_'.strtoupper(bin2hex(random_bytes(4)));
        $manager->create($roleCode, 'Первая роль', []);

        $exception = $this->identityException(
            static fn () => $manager->create($roleCode, 'Вторая роль', []),
        );

        self::assertSame('role_already_exists', $exception->getType());
        self::assertSame(409, $exception->getStatus());
    }

    public function testRejectsInvalidCodeAndUnknownPermission(): void
    {
        $manager = $this->service(RoleManager::class);

        $invalidCode = $this->identityException(
            static fn () => $manager->create('плохая роль', 'Плохая роль', []),
        );
        self::assertSame('invalid_role_code', $invalidCode->getType());

        $unknownPermission = $this->identityException(
            static fn () => $manager->create(
                'ROLE_UNKNOWN_PERMISSION_'.strtoupper(bin2hex(random_bytes(4))),
                'Роль',
                ['unknown.permission'],
            ),
        );
        self::assertSame('permission_not_found', $unknownPermission->getType());
    }

    public function testSystemRoleCannotBeUpdatedOrDeleted(): void
    {
        $role = $this->service(RoleRepository::class)->findByCode('ROLE_ADMIN');
        self::assertNotNull($role);
        $manager = $this->service(RoleManager::class);

        $update = $this->identityException(
            static fn () => $manager->update($role, 'Другой администратор', []),
        );
        self::assertSame('system_role_cannot_be_updated', $update->getType());

        $delete = $this->identityException(static fn () => $manager->delete($role));
        self::assertSame('system_role_cannot_be_deleted', $delete->getType());
    }

    public function testUpdatesAndDeletesCustomRole(): void
    {
        $manager = $this->service(RoleManager::class);
        $repository = $this->service(RoleRepository::class);
        $role = $manager->create(
            'ROLE_TEMPORARY_'.strtoupper(bin2hex(random_bytes(4))),
            'Временная',
            ['role.view'],
        );

        $manager->update($role, '  Обновлённая  ', ['user.view']);
        self::assertSame('Обновлённая', $role->getName());
        self::assertTrue($role->hasPermission('user.view'));
        self::assertFalse($role->hasPermission('role.view'));

        $id = $role->getId();
        $manager->delete($role);
        self::assertNull($repository->find($id));
    }
}
