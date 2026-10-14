<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class RoleManager
{
    public function __construct(
        private RoleRepository $roles,
        private PermissionRepository $permissions,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @param list<string> $permissionCodes */
    public function create(string $code, string $name, array $permissionCodes): Role
    {
        $code = $this->normalizeCode($code);
        if ($this->roles->findByCode($code) !== null) {
            throw new IdentityException('Роль с таким кодом уже существует.', Response::HTTP_CONFLICT, 'role_already_exists');
        }

        $role = new Role($code, trim($name));
        $role->replacePermissions($this->resolvePermissions($permissionCodes));
        $this->entityManager->persist($role);
        $this->entityManager->flush();

        return $role;
    }

    private function normalizeCode(string $code): string
    {
        $code = strtoupper(trim($code));
        if (!str_starts_with($code, 'ROLE_')) {
            $code = 'ROLE_'.$code;
        }
        if (!preg_match('/^ROLE_[A-Z0-9_]+$/', $code)) {
            throw new IdentityException(
                'Код роли может содержать только латинские буквы, цифры и подчёркивание.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'invalid_role_code'
            );
        }
        if (strlen($code) > 100) {
            throw new IdentityException('Код роли не должен быть длиннее 100 символов.', Response::HTTP_UNPROCESSABLE_ENTITY, 'role_code_too_long');
        }

        return $code;
    }

    /** @param list<string> $codes
     * @return list<Permission>
     */
    private function resolvePermissions(array $codes): array
    {
        $codes = array_values(array_unique($codes));
        $permissions = $this->permissions->findByCodes($codes);
        if (count($permissions) !== count($codes)) {
            throw new IdentityException('Одно или несколько разрешений не найдены.', Response::HTTP_UNPROCESSABLE_ENTITY, 'permission_not_found');
        }

        return $permissions;
    }

    /** @param list<string> $permissionCodes */
    public function update(Role $role, string $name, array $permissionCodes): void
    {
        if ($role->isSystem()) {
            throw new IdentityException(
                'Системную роль нельзя изменить через API.',
                Response::HTTP_CONFLICT,
                'system_role_cannot_be_updated',
            );
        }
        $role->rename(trim($name));
        $role->replacePermissions($this->resolvePermissions($permissionCodes));
        $this->entityManager->flush();
    }

    public function delete(Role $role): void
    {
        if ($role->isSystem()) {
            throw new IdentityException('Системную роль нельзя удалить.', Response::HTTP_CONFLICT, 'system_role_cannot_be_deleted');
        }
        $this->entityManager->remove($role);
        $this->entityManager->flush();
    }
}
