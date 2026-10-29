<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Api\Resource\UserResource;
use Cortex\Module\Identity\Domain\Entity\User;

class UserResourceFactory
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
            $user->getDeletedAt()?->format(DATE_ATOM),
            array_values(array_filter($user->getRoles(), static fn(string $role): bool => $role !== 'ROLE_USER')),
            $permissions,
            $user->getLastLoginAt()?->format(DATE_ATOM),
            $user->getCreatedAt()->format(DATE_ATOM),
            $user->getUpdatedAt()->format(DATE_ATOM),
        );
    }
}
