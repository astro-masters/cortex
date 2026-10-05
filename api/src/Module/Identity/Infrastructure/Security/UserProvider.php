<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Cortex\Module\Identity\Application\Service\EmailNormalizer;
use Cortex\Module\Identity\Application\Service\PhoneNormalizer;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<User> */
final readonly class UserProvider implements UserProviderInterface, PasswordUpgraderInterface
{
    public function __construct(
        private UserRepository $users,
        private EmailNormalizer $emails,
        private PhoneNormalizer $phones,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): User
    {
        try {
            $user = str_contains($identifier, '@')
                ? $this->users->findByEmail($this->emails->normalize($identifier))
                : $this->users->findByPhone($this->phones->normalize($identifier));
        } catch (InvalidArgumentException) {
            $user = null;
        }

        if ($user === null) {
            $exception = new UserNotFoundException('Неверный логин или пароль.');
            $exception->setUserIdentifier($identifier);
            throw $exception;
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): User
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Пользователь класса %s не поддерживается.', $user::class));
        }

        $refreshed = $this->users->find($user->getId());
        if ($refreshed === null) {
            throw new UserNotFoundException('Пользователь не найден.');
        }

        return $refreshed;
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Пользователь класса %s не поддерживается.', $user::class));
        }
        $user->upgradePassword($newHashedPassword);
        $this->entityManager->flush();
    }
}
