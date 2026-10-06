<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Identity;

use Carbon\CarbonImmutable;
use Cortex\Module\Identity\Application\Service\RefreshSessionManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\RefreshSessionRepository;

final class RefreshSessionManagerTest extends IdentityFeatureTestCase
{
    public function testCreatesSessionWithHashedTokenAndLimitedMetadata(): void
    {
        $user = $this->createUser();
        $manager = $this->service(RefreshSessionManager::class);

        $created = $manager->create($user, str_repeat('a', 600), '127.0.0.1');
        $manager->flush();

        self::assertNotSame($created['token'], $created['session']->getTokenHash());
        self::assertSame(hash('sha256', $created['token']), $created['session']->getTokenHash());
        self::assertSame(512, mb_strlen((string) $created['session']->getUserAgent()));
        self::assertSame('127.0.0.1', $created['session']->getIpAddress());
        self::assertSame(
            $created['session'],
            $this->service(RefreshSessionRepository::class)->findByToken($created['token']),
        );
    }

    public function testRotationRevokesOldSessionAndCreatesReplacement(): void
    {
        $user = $this->createUser();
        $manager = $this->service(RefreshSessionManager::class);
        $created = $manager->create($user, 'Первый агент', '127.0.0.1');
        $manager->flush();

        $rotated = $manager->rotate($created['token'], 'Второй агент', '127.0.0.2');

        self::assertNotNull($rotated);
        self::assertSame($user, $rotated['user']);
        self::assertNotSame($created['token'], $rotated['token']);
        self::assertTrue($created['session']->isRevoked());
        $replacement = $this->service(RefreshSessionRepository::class)->findByToken($rotated['token']);
        self::assertNotNull($replacement);
        self::assertSame($replacement->getId(), $created['session']->getReplacedById());
    }

    public function testReusingRotatedTokenInvalidatesAllUserTokens(): void
    {
        $user = $this->createUser();
        $manager = $this->service(RefreshSessionManager::class);
        $created = $manager->create($user, null, null);
        $manager->flush();
        $rotated = $manager->rotate($created['token'], null, null);
        self::assertNotNull($rotated);
        $replacement = $this->service(RefreshSessionRepository::class)->findByToken($rotated['token']);
        self::assertNotNull($replacement);
        $authVersion = $user->getAuthVersion();

        self::assertNull($manager->rotate($created['token'], null, null));
        $this->em()->refresh($replacement);

        self::assertTrue($replacement->isRevoked());
        self::assertSame($authVersion + 1, $user->getAuthVersion());
    }

    public function testExpiredTokenIsRejectedAndRevoked(): void
    {
        $user = $this->createUser();
        $manager = $this->service(RefreshSessionManager::class);
        $created = $manager->create($user, null, null);
        $created['session']->setExpiresAt(CarbonImmutable::now('UTC')->subSecond());
        $manager->flush();

        self::assertNull($manager->rotate($created['token'], null, null));
        self::assertTrue($created['session']->isRevoked());
    }

    public function testRevokeAllInvalidatesSessionsAndAuthVersion(): void
    {
        $user = $this->createUser();
        $manager = $this->service(RefreshSessionManager::class);
        $first = $manager->create($user, null, null)['session'];
        $second = $manager->create($user, null, null)['session'];
        $manager->flush();
        $authVersion = $user->getAuthVersion();

        $manager->revokeAll($user);
        $this->em()->refresh($first);
        $this->em()->refresh($second);

        self::assertTrue($first->isRevoked());
        self::assertTrue($second->isRevoked());
        self::assertSame($authVersion + 1, $user->getAuthVersion());
    }
}
