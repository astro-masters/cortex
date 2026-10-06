<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Identity;

use Cortex\Module\Identity\Application\Service\RefreshSessionManager;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Domain\Entity\RefreshSession;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserManagerTest extends IdentityFeatureTestCase
{
    public function testCreatesUserWithNormalizedContactsAndTrimmedProfile(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $phoneTail = (string) random_int(1_000_000_000, 9_999_999_999);
        $user = $this->service(UserManager::class)->create(
            "  Feature.User.{$suffix}@Example.COM ",
            '8'.$phoneTail,
            self::PASSWORD,
            '  Иванов Иван  ',
            '  Инженер  ',
            ['ROLE_OBSERVER'],
        );

        self::assertSame("feature.user.{$suffix}@example.com", $user->getEmail());
        self::assertSame('+7'.$phoneTail, $user->getPhone());
        self::assertSame('Иванов Иван', $user->getFio());
        self::assertSame('Инженер', $user->getWorkPosition());
        self::assertTrue($user->hasRole('ROLE_OBSERVER'));
        self::assertTrue($this->service(UserPasswordHasherInterface::class)->isPasswordValid($user, self::PASSWORD));
    }

    public function testRejectsDuplicateEmailAndPhone(): void
    {
        $existing = $this->createUser();
        $manager = $this->service(UserManager::class);

        $duplicateEmail = $this->identityException(static fn () => $manager->create(
            strtoupper($existing->getEmail()),
            '+79'.random_int(10_000_000, 99_999_999),
            self::PASSWORD,
            'Другой пользователь',
            'Инженер',
            ['ROLE_OBSERVER'],
        ));
        self::assertSame('email_already_used', $duplicateEmail->getType());
        self::assertSame(409, $duplicateEmail->getStatus());

        $duplicatePhone = $this->identityException(static fn () => $manager->create(
            'other-'.bin2hex(random_bytes(4)).'@example.com',
            $existing->getPhone(),
            self::PASSWORD,
            'Другой пользователь',
            'Инженер',
            ['ROLE_OBSERVER'],
        ));
        self::assertSame('phone_already_used', $duplicatePhone->getType());
    }

    public function testRejectsInvalidContactsPasswordAndRole(): void
    {
        $manager = $this->service(UserManager::class);
        $phone = '+79'.random_int(10_000_000, 99_999_999);
        $suffix = bin2hex(random_bytes(4));

        $invalidEmail = $this->identityException(static fn () => $manager->create(
            'invalid-email',
            $phone,
            self::PASSWORD,
            'Пользователь',
            'Инженер',
            ['ROLE_OBSERVER'],
        ));
        self::assertSame('validation_error', $invalidEmail->getType());

        $shortPassword = $this->identityException(static fn () => $manager->create(
            "short-password-{$suffix}@example.com",
            $phone,
            'short',
            'Пользователь',
            'Инженер',
            ['ROLE_OBSERVER'],
        ));
        self::assertSame('password_too_short', $shortPassword->getType());

        $unknownRole = $this->identityException(static fn () => $manager->create(
            "unknown-role-{$suffix}@example.com",
            $phone,
            self::PASSWORD,
            'Пользователь',
            'Инженер',
            ['ROLE_UNKNOWN_'.strtoupper($suffix)],
        ));
        self::assertSame('role_not_found', $unknownRole->getType());
    }

    public function testLastActiveAdministratorCannotLoseRoleOrBeBlocked(): void
    {
        $admin = $this->createUser(['ROLE_ADMIN']);
        $repository = $this->service(UserRepository::class);
        foreach ($repository->findAll() as $user) {
            if ($user !== $admin && $user->hasRole('ROLE_ADMIN') && $user->getStatus() === UserStatus::Active) {
                $user->block();
            }
        }
        $this->em()->flush();
        self::assertSame(1, $repository->countActiveByRoleCode('ROLE_ADMIN'));

        $manager = $this->service(UserManager::class);
        $removeRole = $this->identityException(static fn () => $manager->update(
            $admin,
            $admin->getEmail(),
            $admin->getPhone(),
            $admin->getFio(),
            $admin->getWorkPosition(),
            ['ROLE_OBSERVER'],
        ));
        self::assertSame('last_admin_role_cannot_be_removed', $removeRole->getType());

        $block = $this->identityException(static fn () => $manager->block($admin));
        self::assertSame('last_admin_cannot_be_blocked', $block->getType());
        self::assertSame(UserStatus::Active, $admin->getStatus());
    }

    public function testPasswordChangeAndBlockRevokeRefreshSessions(): void
    {
        $user = $this->createUser();
        $sessions = $this->service(RefreshSessionManager::class);
        $first = $sessions->create($user, 'PHPUnit', '127.0.0.1')['session'];
        $sessions->flush();
        $initialAuthVersion = $user->getAuthVersion();

        $manager = $this->service(UserManager::class);
        $manager->changePassword($user, 'Changed-password-123');
        $this->em()->refresh($first);
        self::assertTrue($first->isRevoked());
        self::assertSame($initialAuthVersion + 1, $user->getAuthVersion());
        self::assertTrue(
            $this->service(UserPasswordHasherInterface::class)->isPasswordValid($user, 'Changed-password-123'),
        );

        $second = $sessions->create($user, 'PHPUnit', '127.0.0.1')['session'];
        $sessions->flush();
        $manager->block($user);
        $this->refresh($second);
        self::assertTrue($second->isRevoked());
        self::assertSame(UserStatus::Blocked, $user->getStatus());
    }

    private function refresh(RefreshSession $session): void
    {
        $this->em()->refresh($session);
    }
}
