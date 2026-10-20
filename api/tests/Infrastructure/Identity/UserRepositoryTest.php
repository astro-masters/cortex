<?php

declare(strict_types=1);

namespace Cortex\Tests\Infrastructure\Identity;

use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Application\Service\UserManager;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Cortex\Tests\Feature\Identity\IdentityFeatureTestCase;

final class UserRepositoryTest extends IdentityFeatureTestCase
{
    public function testSearchesByNameEmailAndPhone(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $user = $this->createSearchUser(
            "repository-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            "Репозиторий {$suffix}",
        );
        $repository = $this->service(UserRepository::class);

        self::assertSame([$user], $repository->search($suffix, 1, 10));
        self::assertSame([$user], $repository->search(strtoupper("repository-{$suffix}"), 1, 10));
        self::assertSame([$user], $repository->search(substr($user->getPhone(), -6), 1, 10));
        self::assertSame(1, $repository->countSearch($suffix));
    }

    public function testFiltersSearchResultsByRoleAndStatus(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $roleCode = 'ROLE_FILTER_'.strtoupper($suffix);
        $this->service(RoleManager::class)->create($roleCode, 'Роль для фильтра', []);
        $active = $this->service(UserManager::class)->create(
            "active-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            self::PASSWORD,
            "Активный {$suffix}",
            'Тестировщик',
            [$roleCode],
        );
        $blocked = $this->service(UserManager::class)->create(
            "blocked-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            self::PASSWORD,
            "Заблокированный {$suffix}",
            'Тестировщик',
            [$roleCode],
        );
        $blocked->block();
        $this->em()->flush();

        $repository = $this->service(UserRepository::class);

        self::assertSame([$active], $repository->search($suffix, 1, 10, $roleCode, UserStatus::Active));
        self::assertSame([$blocked], $repository->search($suffix, 1, 10, $roleCode, UserStatus::Blocked));
        self::assertSame(1, $repository->countSearch($suffix, $roleCode, UserStatus::Blocked));
    }

    private function createSearchUser(string $email, string $phone, string $fio): User
    {
        return $this->service(UserManager::class)->create(
            $email,
            $phone,
            self::PASSWORD,
            $fio,
            'Тестировщик',
            ['ROLE_OBSERVER'],
        );
    }

    public function testTreatsSqlWildcardsAsLiteralCharacters(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $literal = $this->createSearchUser(
            "literal_{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            "Литерал {$suffix}",
        );
        $this->createSearchUser(
            "literalx{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            "Подстановка {$suffix}",
        );
        $repository = $this->service(UserRepository::class);

        self::assertSame([$literal], $repository->search("_{$suffix}", 1, 10));
        self::assertSame(1, $repository->countSearch("_{$suffix}"));
    }

    public function testPaginatesSearchResultsInNameOrder(): void
    {
        $suffix = bin2hex(random_bytes(4));
        $second = $this->createSearchUser(
            "second-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            "{$suffix} Бета",
        );
        $first = $this->createSearchUser(
            "first-{$suffix}@example.com",
            '+79'.random_int(10_000_000, 99_999_999),
            "{$suffix} Альфа",
        );
        $repository = $this->service(UserRepository::class);

        self::assertSame([$first], $repository->search($suffix, 1, 1));
        self::assertSame([$second], $repository->search($suffix, 2, 1));
        self::assertSame(2, $repository->countSearch($suffix));
    }

    public function testCountsOnlyActiveUsersWithRequestedRole(): void
    {
        $roleCode = 'ROLE_COUNT_'.strtoupper(bin2hex(random_bytes(4)));
        $this->service(RoleManager::class)->create($roleCode, 'Роль для подсчёта', []);
        $active = $this->createUser([$roleCode]);
        $blocked = $this->createUser([$roleCode]);
        $blocked->block();
        $this->em()->flush();

        self::assertSame(UserStatus::Active, $active->getStatus());
        self::assertSame(1, $this->service(UserRepository::class)->countActiveByRoleCode($roleCode));
    }
}
