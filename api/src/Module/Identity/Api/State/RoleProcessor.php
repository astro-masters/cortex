<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Api\Dto\RoleRequest;
use Cortex\Module\Identity\Api\Resource\RoleResource;
use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Application\Service\RoleResourceFactory;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use LogicException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

/** @implements ProcessorInterface<object|null, RoleResource|null> */
final readonly class RoleProcessor implements ProcessorInterface
{
    public function __construct(
        private RoleRepository $roles,
        private RoleManager $manager,
        private RoleResourceFactory $resources,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?RoleResource
    {
        return match ($operation->getName()) {
            'Identity.Role.Create' => $this->create($data),
            'Identity.Role.Update' => $this->update($this->findRole($uriVariables), $data),
            'Identity.Role.Delete' => $this->delete($this->findRole($uriVariables)),
            default => throw new LogicException('Операция роли не поддерживается.'),
        };
    }

    private function create(mixed $data): RoleResource
    {
        $request = $this->roleRequest($data);
        if ($request->code === null || trim($request->code) === '') {
            throw new IdentityException('Укажите код роли.', Response::HTTP_UNPROCESSABLE_ENTITY, 'role_code_required');
        }

        return $this->resources->create($this->manager->create($request->code, $request->name, $request->permissions));
    }

    private function roleRequest(mixed $data): RoleRequest
    {
        if (!$data instanceof RoleRequest) {
            throw new LogicException('Некорректные данные роли.');
        }

        return $data;
    }

    private function update(Role $role, mixed $data): RoleResource
    {
        $request = $this->roleRequest($data);
        $this->manager->update($role, $request->name, $request->permissions);

        return $this->resources->create($role);
    }

    /** @param array<string, mixed> $uriVariables */
    private function findRole(array $uriVariables): Role
    {
        $id = $uriVariables['id'] ?? null;
        $role = is_string($id) && Uuid::isValid($id) ? $this->roles->find(Uuid::fromString($id)) : null;
        if (!$role instanceof Role) {
            throw new IdentityException('Роль не найдена.', Response::HTTP_NOT_FOUND, 'role_not_found');
        }

        return $role;
    }

    private function delete(Role $role): null
    {
        $this->manager->delete($role);

        return null;
    }
}
