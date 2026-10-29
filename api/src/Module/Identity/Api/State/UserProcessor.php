<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Identity\Api\Dto\AssignRolesRequest;
use Cortex\Module\Identity\Api\Dto\CreateUserRequest;
use Cortex\Module\Identity\Api\Dto\UpdateUserRequest;
use Cortex\Module\Identity\Api\Resource\UserResource;
use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Application\Service\UserResourceFactory;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, UserResource> */
final readonly class UserProcessor implements ProcessorInterface
{
    public function __construct(
        private UserRepository $users,
        private UserManager $manager,
        private UserResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): UserResource
    {
        $user = match ($operation->getName()) {
            'Identity.User.Create' => $this->create($data),
            'Identity.User.Update' => $this->update($this->findUser($uriVariables), $data),
            'Identity.User.AssignRoles' => $this->assignRoles($this->findUser($uriVariables), $data),
            'Identity.User.Block' => $this->block($this->findUser($uriVariables)),
            'Identity.User.Unblock' => $this->unblock($this->findUser($uriVariables)),
            'Identity.User.Delete' => $this->delete($this->findUser($uriVariables)),
            'Identity.User.Restore' => $this->restore($this->findUser($uriVariables, true)),
            default => throw new \LogicException('Операция пользователя не поддерживается.'),
        };

        return $this->resources->create($user);
    }

    private function create(mixed $data): User
    {
        if (!$data instanceof CreateUserRequest) {
            throw new \LogicException('Некорректные данные создания пользователя.');
        }

        return $this->manager->create(
            $data->email,
            $data->phone,
            $data->password ?? bin2hex(random_bytes(24)),
            $data->fio,
            $data->workPosition,
            $data->roles,
        );
    }

    private function update(User $user, mixed $data): User
    {
        if (!$data instanceof UpdateUserRequest) {
            throw new \LogicException('Некорректные данные изменения пользователя.');
        }
        $this->manager->update(
            $user,
            $data->email ?? $user->getEmail(),
            $data->phone ?? $user->getPhone(),
            $data->fio ?? $user->getFio(),
            $data->workPosition ?? $user->getWorkPosition(),
            $data->roles ?? $this->roleCodes($user),
        );

        return $user;
    }

    /** @return list<string> */
    private function roleCodes(User $user): array
    {
        return array_values(array_filter($user->getRoles(), static fn(string $role): bool => $role !== 'ROLE_USER'));
    }

    /** @param array<string, mixed> $uriVariables */
    private function findUser(array $uriVariables, bool $includeDeleted = false): User
    {
        $id = $uriVariables['id'] ?? null;
        $user = is_string($id) ? $this->users->findById($id, $includeDeleted) : null;
        if ($user === null) {
            throw new IdentityException('Пользователь не найден.', Response::HTTP_NOT_FOUND, 'user_not_found');
        }

        return $user;
    }

    private function assignRoles(User $user, mixed $data): User
    {
        if (!$data instanceof AssignRolesRequest) {
            throw new \LogicException('Некорректные данные назначения ролей.');
        }
        $this->manager->update(
            $user,
            $user->getEmail(),
            $user->getPhone(),
            $user->getFio(),
            $user->getWorkPosition(),
            $data->roles,
        );

        return $user;
    }

    private function block(User $user): User
    {
        if ($this->security->getUser() === $user) {
            throw new IdentityException(
                'Нельзя заблокировать собственную учётную запись.',
                Response::HTTP_CONFLICT,
                'cannot_block_self',
            );
        }
        $this->manager->block($user);

        return $user;
    }

    private function delete(User $user): User
    {
        if ($this->security->getUser() === $user) {
            throw new IdentityException('Нельзя удалить собственную учётную запись.', Response::HTTP_CONFLICT, 'cannot_delete_self');
        }
        $this->manager->delete($user);

        return $user;
    }

    private function restore(User $user): User
    {
        if ($user->getDeletedAt() === null) {
            throw new IdentityException('Пользователь не удалён.', Response::HTTP_CONFLICT, 'user_not_deleted');
        }
        $this->manager->restore($user);

        return $user;
    }

    private function unblock(User $user): User
    {
        $this->manager->activate($user);

        return $user;
    }
}
