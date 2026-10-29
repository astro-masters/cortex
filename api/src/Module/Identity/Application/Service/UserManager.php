<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

readonly class UserManager
{
    private const string ADMIN_ROLE = 'ROLE_ADMIN';

    public function __construct(
        private UserRepository $users,
        private RoleRepository $roles,
        private RefreshSessionManager $refreshSessions,
        private EmailNormalizer $emails,
        private PhoneNormalizer $phones,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @param list<string> $roleCodes */
    public function create(
        string $email,
        string $phone,
        string $plainPassword,
        string $fio,
        string $workPosition,
        array $roleCodes,
    ): User {
        [$email, $phone] = $this->normalizeContacts($email, $phone);
        $this->assertContactsAvailable($email, $phone);
        $this->assertPassword($plainPassword);
        $roles = $this->resolveRoles($roleCodes);

        $user = new User($email, $phone, '', trim($fio), trim($workPosition));
        $user->upgradePassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->replaceRoles($roles);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /** @return array{string, string} */
    private function normalizeContacts(string $email, string $phone): array
    {
        try {
            return [$this->emails->normalize($email), $this->phones->normalize($phone)];
        } catch (InvalidArgumentException $exception) {
            throw new IdentityException($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_error');
        }
    }

    private function assertContactsAvailable(string $email, string $phone, ?User $except = null): void
    {
        $emailOwner = $this->users->findByEmail($email);
        if ($emailOwner !== null && $emailOwner !== $except) {
            throw new IdentityException('Пользователь с таким email уже существует.', Response::HTTP_CONFLICT, 'email_already_used');
        }
        $phoneOwner = $this->users->findByPhone($phone);
        if ($phoneOwner !== null && $phoneOwner !== $except) {
            throw new IdentityException('Пользователь с таким телефоном уже существует.', Response::HTTP_CONFLICT, 'phone_already_used');
        }
    }

    private function assertPassword(string $plainPassword): void
    {
        if (mb_strlen($plainPassword) < 12) {
            throw new IdentityException('Пароль должен содержать не менее 12 символов.', Response::HTTP_UNPROCESSABLE_ENTITY, 'password_too_short');
        }
    }

    /** @param list<string> $roleCodes
     * @return list<Role>
     */
    private function resolveRoles(array $roleCodes): array
    {
        $roleCodes = array_values(array_unique($roleCodes));
        $roles = $this->roles->findByCodes($roleCodes);
        if (count($roles) !== count($roleCodes)) {
            throw new IdentityException('Одна или несколько ролей не найдены.', Response::HTTP_UNPROCESSABLE_ENTITY, 'role_not_found');
        }

        return $roles;
    }

    /** @param list<string> $roleCodes */
    public function update(
        User $user,
        string $email,
        string $phone,
        string $fio,
        string $workPosition,
        array $roleCodes,
    ): void {
        [$email, $phone] = $this->normalizeContacts($email, $phone);
        $this->assertContactsAvailable($email, $phone, $user);
        $this->assertAdminRemains($user, $roleCodes);
        $user->updateProfile($email, $phone, trim($fio), trim($workPosition));
        $user->replaceRoles($this->resolveRoles($roleCodes));
        $this->entityManager->flush();
    }

    /** @param list<string> $roleCodes */
    private function assertAdminRemains(User $user, array $roleCodes): void
    {
        if (
            $user->hasRole(self::ADMIN_ROLE)
            && !in_array(self::ADMIN_ROLE, $roleCodes, true)
            && $this->users->countActiveByRoleCode(self::ADMIN_ROLE) <= 1
        ) {
            throw new IdentityException(
                'Нельзя снять роль у последнего активного администратора.',
                Response::HTTP_CONFLICT,
                'last_admin_role_cannot_be_removed',
            );
        }
    }

    public function changePassword(User $user, string $plainPassword): void
    {
        $this->assertPassword($plainPassword);
        $user->changePassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $this->refreshSessions->revokeSessions($user);
    }

    public function block(User $user): void
    {
        if ($user->hasRole(self::ADMIN_ROLE) && $this->users->countActiveByRoleCode(self::ADMIN_ROLE) <= 1) {
            throw new IdentityException(
                'Нельзя заблокировать последнего активного администратора.',
                Response::HTTP_CONFLICT,
                'last_admin_cannot_be_blocked',
            );
        }
        $user->block();
        $this->refreshSessions->revokeSessions($user);
    }

    public function delete(User $user): void
    {
        if ($user->hasRole(self::ADMIN_ROLE) && $this->users->countActiveByRoleCode(self::ADMIN_ROLE) <= 1) {
            throw new IdentityException('Нельзя удалить последнего активного администратора.', Response::HTTP_CONFLICT, 'last_admin_cannot_be_deleted');
        }
        $user->softDelete();
        $this->refreshSessions->revokeSessions($user);
    }

    public function activate(User $user): void
    {
        $user->activate();
        $this->entityManager->flush();
    }

    public function restore(User $user): void
    {
        $user->restore();
        $this->entityManager->flush();
    }
}
