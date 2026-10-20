<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\UserResource;
use Cortex\Module\Identity\Application\Service\UserResourceFactory;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Cortex\Shared\Api\Grid\GridCollectionResponse;
use Cortex\Shared\Api\Grid\GridQuery;
use Cortex\Shared\Api\Response\PaginatedCollectionResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** @implements ProviderInterface<object> */
final readonly class UserProvider implements ProviderInterface
{
    public function __construct(
        private UserRepository $users,
        private RoleRepository $roles,
        private UserResourceFactory $resources,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            if (!$request instanceof Request) {
                throw new \LogicException('Запрос коллекции пользователей недоступен.');
            }
            if (!$request->query->has('query') && !$request->query->has('role') && !$request->query->has('status')
                && !$request->query->has('itemsPerPage') && !$request->query->has('perPage')) {
                return $this->gridCollection($request);
            }
            $page = max(1, $request->query->getInt('page', 1));
            $itemsPerPage = $request->query->getInt('itemsPerPage', $request->query->getInt('perPage', 32));
            $itemsPerPage = min(200, max(1, $itemsPerPage));
            $query = trim((string) $request->query->get('query', '')) ?: null;
            $role = trim((string) $request->query->get('role', '')) ?: null;
            $requestedStatus = $request->query->get('status');
            $status = is_string($requestedStatus) ? UserStatus::tryFrom($requestedStatus) : null;

            return new PaginatedCollectionResponse(
                array_map($this->resources->create(...), $this->users->search($query, $page, $itemsPerPage, $role, $status)),
                $page,
                $itemsPerPage,
                $this->users->countSearch($query, $role, $status),
            );
        }

        $id = $uriVariables['id'] ?? null;
        if (!is_string($id)) {
            return null;
        }

        $user = $this->users->findById($id);

        return $user === null ? null : $this->resources->create($user);
    }
    private function gridCollection(Request $request): GridCollectionResponse
    {
        $grid = GridQuery::fromRequest($request, ['query', 'role', 'status', '>=createdAt', '<=createdAt'], ['fio', 'email', 'phone', 'workPosition', 'status', 'createdAt'], 32);
        if (isset($grid->filters['status']) && !in_array($grid->filters['status'], ['active', 'blocked'], true)) {
            throw new BadRequestHttpException('Недопустимый статус пользователя.');
        }
        $roleOptions = array_map(
            static fn($role): array => ['id' => $role->getCode(), 'title' => $role->getName()],
            $this->roles->findAllWithPermissions(),
        );

        return new GridCollectionResponse([
            'code' => 'identity-users',
            'searchTitle' => 'ФИО, email или телефону',
            'columns' => [
                ['key' => 'fio', 'label' => 'Пользователь', 'sortable' => true],
                ['key' => 'email', 'label' => 'Email', 'sortable' => true],
                ['key' => 'phone', 'label' => 'Телефон', 'sortable' => true],
                ['key' => 'workPosition', 'label' => 'Должность', 'sortable' => true],
                ['key' => 'roles', 'label' => 'Роли', 'sortable' => false, 'format' => 'join'],
                ['key' => 'status', 'label' => 'Статус', 'sortable' => true, 'format' => 'map', 'labels' => ['active' => 'Активен', 'blocked' => 'Заблокирован']],
            ],
            'filters' => [
                ['name' => 'role', 'key' => 'role', 'widget' => 'select', 'label' => 'Роль', 'placeholder' => 'Все роли', 'items' => $roleOptions],
                ['name' => 'status', 'key' => 'status', 'widget' => 'select', 'label' => 'Статус', 'placeholder' => 'Любой статус', 'items' => [
                    ['id' => 'active', 'title' => 'Активен'], ['id' => 'blocked', 'title' => 'Заблокирован'],
                ]],
                ['name' => 'createdFrom', 'key' => 'createdAt', 'operator' => '>=', 'widget' => 'datetime', 'label' => 'Создан после'],
                ['name' => 'createdTo', 'key' => 'createdAt', 'operator' => '<=', 'widget' => 'datetime', 'label' => 'Создан до'],
            ],
            'pagination' => ['defaultPerPage' => 32, 'allowedPerPage' => [32, 50, 100]],
        ], array_map($this->resources->create(...), $this->users->searchGrid($grid)), $grid, $this->users->countGrid($grid));
    }
}
