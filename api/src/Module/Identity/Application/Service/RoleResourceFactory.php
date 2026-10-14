<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Api\Resource\RoleResource;
use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Domain\Entity\Role;

final class RoleResourceFactory
{
    public function create(Role $role): RoleResource
    {
        return new RoleResource(
            $role->getId()->toRfc4122(),
            $role->getCode(),
            $role->getName(),
            $role->isSystem(),
            array_values(
                array_map(
                    static fn(Permission $permission): string => $permission->getCode(),
                    $role->getPermissions()->toArray(),
                )
            ),
        );
    }
}
