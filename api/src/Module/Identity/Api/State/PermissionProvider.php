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
            $filters = $context['filters'] ?? [];
            return array_map(
                $this->create(...),
                $this->permissions->findFiltered(
                    $this->filterValue($filters, 'module'),
                    $this->filterValue($filters, 'code'),
                    $this->filterValue($filters, 'codeQuery'),
                    $this->filterValue($filters, 'query'),
                ),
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

    /** @param array<string, mixed> $filters */
    private function filterValue(array $filters, string $name): ?string
    {
        $value = $filters[$name] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
