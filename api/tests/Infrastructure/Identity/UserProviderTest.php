<?php

declare(strict_types=1);

namespace Cortex\Tests\Infrastructure\Identity;

use Cortex\Module\Identity\Infrastructure\Security\UserProvider;
use Cortex\Tests\Feature\Identity\IdentityFeatureTestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class UserProviderTest extends IdentityFeatureTestCase
{
    public function testLoadsUserByNormalizedEmailAndPhone(): void
    {
        $user = $this->createUser();
        $provider = $this->service(UserProvider::class);

        self::assertSame($user, $provider->loadUserByIdentifier('  '.strtoupper($user->getEmail()).'  '));
        self::assertSame($user, $provider->loadUserByIdentifier($user->getPhone()));
    }

    public function testConcealsInvalidAndUnknownIdentifier(): void
    {
        $provider = $this->service(UserProvider::class);

        foreach (['invalid-email', 'unknown@example.com'] as $identifier) {
            try {
                $provider->loadUserByIdentifier($identifier);
                self::fail('Ожидалось исключение UserNotFoundException.');
            } catch (UserNotFoundException $exception) {
                self::assertSame('Неверный логин или пароль.', $exception->getMessage());
                self::assertSame($identifier, $exception->getUserIdentifier());
            }
        }
    }
}
