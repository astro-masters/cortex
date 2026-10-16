<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Identity;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Service\PermissionRegistry;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Tests\Feature\FeatureTestCase;
use Cortex\Tests\Traits\DatabaseTransactions;
use LogicException;

abstract class IdentityFeatureTestCase extends FeatureTestCase
{
    use DatabaseTransactions;

    protected const string PASSWORD = 'Test-password-123';

    protected function setUp(): void
    {
        parent::setUp();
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
    protected function createUser(array $roles = ['ROLE_OBSERVER']): User
    {
        $suffix = bin2hex(random_bytes(6));

        return $this->service(UserManager::class)->create(
            "feature-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            self::PASSWORD,
            'Тестовый Пользователь',
            'Тестировщик',
            $roles,
        );
    }

    protected function identityException(callable $callback): IdentityException
    {
        try {
            $callback();
        } catch (IdentityException $exception) {
            return $exception;
        }

        self::fail('Ожидалось исключение IdentityException. Бизнес-правило решило взять выходной.');
    }
}
