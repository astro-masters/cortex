<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\PermissionResource;
use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;

/** @implements ProviderInterface<PermissionResource> */
final readonly class PermissionProvider implements ProviderInterface
{
    public function __construct(private PermissionRepository $permissions)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            return array_map(
                $this->create(...),
                $this->permissions->findBy([], ['module' => 'ASC', 'code' => 'ASC']),
            );
        }

        $code = $uriVariables['code'] ?? null;
        $permission = is_string($code) ? $this->permissions->findByCode($code) : null;

        return $permission === null ? null : $this->create($permission);
    }

    private function create(Permission $permission): PermissionResource
    {
        return new PermissionResource($permission->getCode(), $permission->getName(), $permission->getModule());
    }
}
