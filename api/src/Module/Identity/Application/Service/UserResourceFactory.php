<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Api\Resource\UserResource;
use Cortex\Module\Identity\Domain\Entity\User;

final class UserResourceFactory
{
    public function create(User $user): UserResource
    {
        $permissions = [];
        foreach ($user->getRoleEntities() as $role) {
            foreach ($role->getPermissions() as $permission) {
                $permissions[] = $permission->getCode();
            }
        }
        $permissions = array_values(array_unique($permissions));
        sort($permissions);

        return new UserResource(
            $user->getId()->toRfc4122(),
            $user->getEmail(),
            $user->getPhone(),
            $user->getFio(),
            $user->getWorkPosition(),
            $user->getStatus()->value,
            array_values(array_filter($user->getRoles(), static fn (string $role): bool => $role !== 'ROLE_USER')),
            $permissions,
            $user->getLastLoginAt()?->toIso8601String(),
            $user->getCreatedAt()->toIso8601String(),
            $user->getUpdatedAt()->toIso8601String(),
        );
    }
}
