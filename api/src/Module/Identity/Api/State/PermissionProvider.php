<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\PermissionResource;
use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<object> */
final readonly class PermissionProvider implements ProviderInterface
{
    public function __construct(private PermissionRepository $permissions)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            if (!$request instanceof Request) {
                throw new \LogicException('Запрос коллекции прав недоступен.');
            }
            if (!$request->query->has('module') && !$request->query->has('code')
                && !$request->query->has('codeQuery') && !$request->query->has('query')) {
                return $this->gridCollection($request);
            }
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

    private function gridCollection(Request $request): GridCollectionResponse
    {
        $grid = GridQuery::fromRequest($request, ['query', 'module', 'code'], ['module', 'name', 'code'], 30);
        $allPermissions = $this->permissions->findFiltered(null, null, null, null);
        $modules = array_values(array_unique(array_map(static fn($permission): string => $permission->getModule(), $allPermissions)));
        sort($modules);

        return new GridCollectionResponse([
            'code' => 'identity-permissions',
            'searchTitle' => 'правам доступа',
            'columns' => [
                ['key' => 'module', 'label' => 'Модуль', 'sortable' => true],
                ['key' => 'name', 'label' => 'Право', 'sortable' => true],
                ['key' => 'code', 'label' => 'Код', 'sortable' => true],
            ],
            'filters' => [
                ['name' => 'module', 'key' => 'module', 'widget' => 'select', 'label' => 'Модуль', 'items' => array_map(static fn(string $module): array => ['id' => $module, 'title' => $module], $modules)],
                ['name' => 'code', 'key' => 'code', 'widget' => 'autosuggest', 'label' => 'Код', 'datasource' => ['url' => '/permissions', 'queryParam' => 'codeQuery', 'idKey' => 'code', 'labelKey' => 'code', 'minChars' => 1],
                    'initialItems' => array_map(static fn($permission): array => ['id' => $permission->getCode(), 'title' => $permission->getCode()], $allPermissions)],
            ],
            'pagination' => ['defaultPerPage' => 30, 'allowedPerPage' => [30, 50, 100]],
        ], array_map(static fn($permission): PermissionResource => new PermissionResource($permission->getCode(), $permission->getName(), $permission->getModule()), $this->permissions->findGridPage($grid)), $grid, $this->permissions->countGrid($grid));
    }
}
