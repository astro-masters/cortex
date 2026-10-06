<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Identity;

use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;

final class PermissionRegistryTest extends IdentityFeatureTestCase
{
    public function testSynchronizationIsIdempotentAndAdminReceivesEveryPermission(): void
    {
        $registry = $this->service(PermissionRegistry::class);
        $permissions = $this->service(PermissionRepository::class);
        $roles = $this->service(RoleRepository::class);
        $permissionCount = $permissions->count([]);
        $roleCount = $roles->count([]);

        $registry->synchronize();

        self::assertSame($permissionCount, $permissions->count([]));
        self::assertSame($roleCount, $roles->count([]));
        $admin = $roles->findByCode('ROLE_ADMIN');
        self::assertNotNull($admin);
        self::assertCount(count($registry->definitions()), $admin->getPermissions());
        foreach (array_keys($registry->definitions()) as $code) {
            self::assertTrue($admin->hasPermission($code), sprintf('У администратора отсутствует право %s.', $code));
        }
    }
}
