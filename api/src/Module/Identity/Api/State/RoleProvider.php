<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\RoleResource;
use Cortex\Module\Identity\Application\Service\RoleResourceFactory;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<object> */
final readonly class RoleProvider implements ProviderInterface
{
    public function __construct(
        private RoleRepository $roles,
        private PermissionRepository $permissions,
        private RoleResourceFactory $resources,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            return $this->gridCollection($context['request'] ?? null);
        }

        $id = $uriVariables['id'] ?? null;
        $role = is_string($id) && Uuid::isValid($id) ? $this->roles->find(Uuid::fromString($id)) : null;

        return $role instanceof Role ? $this->resources->create($role) : null;
    }

    private function gridCollection(?Request $request): GridCollectionResponse
    {
        if (!$request instanceof Request) {
            throw new \LogicException('Запрос коллекции ролей недоступен.');
        }
        $grid = GridQuery::fromRequest($request, ['query', 'name', 'code', 'type'], ['name', 'code', 'system'], 30);
        if (isset($grid->filters['type']) && !in_array($grid->filters['type'], ['system', 'custom'], true)) {
            throw new BadRequestHttpException('Недопустимый тип роли.');
        }
        $permissionNames = [];
        foreach ($this->permissions->findFiltered(null, null, null, null) as $permission) {
            $permissionNames[$permission->getCode()] = $permission->getName();
        }

        return new GridCollectionResponse([
            'code' => 'identity-roles',
            'searchTitle' => 'ролям',
            'columns' => [
                ['key' => 'name', 'label' => 'Роль', 'sortable' => true],
                ['key' => 'code', 'label' => 'Код', 'sortable' => true],
                ['key' => 'system', 'label' => 'Тип', 'sortable' => true, 'format' => 'map', 'labels' => ['1' => 'Системная', '0' => 'Пользовательская']],
                ['key' => 'permissions', 'label' => 'Права', 'sortable' => false, 'format' => 'badges', 'labels' => $permissionNames, 'width' => '420px'],
            ],
            'filters' => [
                ['name' => 'name', 'key' => 'name', 'widget' => 'text', 'label' => 'Название'],
                ['name' => 'code', 'key' => 'code', 'widget' => 'text', 'label' => 'Код'],
                ['name' => 'type', 'key' => 'type', 'widget' => 'select', 'label' => 'Тип', 'items' => [
                    ['id' => 'system', 'title' => 'Системная'], ['id' => 'custom', 'title' => 'Пользовательская'],
                ]],
            ],
            'pagination' => ['defaultPerPage' => 30, 'allowedPerPage' => [30, 50, 100]],
        ], array_map($this->resources->create(...), $this->roles->findGridPage($grid)), $grid, $this->roles->countGrid($grid));
    }
}
