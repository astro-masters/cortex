<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Identity;

use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Security\AuthCookieManager;
use Cortex\Tests\Api\ApiTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use LogicException;
use Symfony\Contracts\HttpClient\ResponseInterface;

abstract class IdentityApiTestCase extends ApiTestCase
{
    use DatabaseTransactions;

    protected const string PASSWORD = 'Test-password-123';

    protected function synchronizeRbac(): void
    {
        $this->service(PermissionRegistry::class)->synchronize();
    }

    /** @template T of object
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        if (!$service instanceof $id) {
            throw new LogicException(sprintf('Сервис %s недоступен в тестовом контейнере.', $id));
        }

        return $service;
    }

    /** @param list<string> $roles */
    protected function createUser(array $roles = ['ROLE_ADMIN']): User
    {
        $suffix = bin2hex(random_bytes(6));
        $phone = '+79'.random_int(10_000_000, 99_999_999);

        return $this->service(UserManager::class)->create(
            "test-{$suffix}@example.com",
            $phone,
            self::PASSWORD,
            'Тестовый Пользователь',
            'Тестировщик',
            $roles,
        );
    }

    protected function login(User $user, string $password = self::PASSWORD): ResponseInterface
    {
        return $this->post('/auth/login', [
            'identifier' => $user->getEmail(),
            'password' => $password,
        ]);
    }

    /** @return array<string, string> */
    protected function csrfHeaders(): array
    {
        $cookie = $this->client->getCookieJar()->get(AuthCookieManager::CSRF_COOKIE, '/', 'localhost');
        if ($cookie === null) {
            throw new LogicException('CSRF-cookie отсутствует: сначала выполните вход через login().');
        }

        return ['x-csrf-token' => $cookie->getValue()];
    }
}
