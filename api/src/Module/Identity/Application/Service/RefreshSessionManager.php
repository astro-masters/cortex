<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Carbon\CarbonImmutable;
use Cortex\Module\Identity\Domain\Entity\RefreshSession;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Doctrine\RefreshSessionRepository;
use Doctrine\ORM\EntityManagerInterface;

readonly class RefreshSessionManager
{
    public function __construct(
        private RefreshSessionRepository $sessions,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @return array{user: User, token: string}|null */
    public function rotate(string $token, ?string $userAgent, ?string $ipAddress): ?array
    {
        return $this->entityManager->wrapInTransaction(fn(): ?array => $this->rotateLocked($token, $userAgent, $ipAddress));
    }

    /** @return array{user: User, token: string}|null */
    private function rotateLocked(string $token, ?string $userAgent, ?string $ipAddress): ?array
    {
        $current = $this->sessions->findByTokenForUpdate($token);
        if ($current === null) {
            return null;
        }

        $user = $current->getUser();
        if ($current->isRevoked()) {
            $user->revokeTokens();
            $this->sessions->revokeAll($user);
            $this->entityManager->flush();

            return null;
        }

        if (!$current->isActive(CarbonImmutable::now('UTC'))) {
            $current->revoke();
            $this->entityManager->flush();

            return null;
        }

        $created = $this->create($user, $userAgent, $ipAddress);
        $current->revoke($created['session']->getId());
        $this->entityManager->flush();

        return ['user' => $user, 'token' => $created['token']];
    }

    public function revokeAll(User $user): void
    {
        $user->revokeTokens();
        $this->revokeSessions($user);
    }

    public function revokeSessions(User $user): void
    {
        $this->sessions->revokeAll($user);
        $this->entityManager->flush();
    }

    public function flush(): void
    {
        $this->entityManager->flush();
    }

    public function revoke(string $token): void
    {
        $session = $this->sessions->findByToken($token);
        if ($session !== null) {
            $session->revoke();
            $this->entityManager->flush();
        }
    }

    /** @return array{session: RefreshSession, token: string} */
    public function create(User $user, ?string $userAgent, ?string $ipAddress): array
    {
        $token = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $session = new RefreshSession(
            $user,
            hash('sha256', $token),
            CarbonImmutable::now('UTC')->addSeconds(2_592_000),
            $userAgent !== null ? mb_substr($userAgent, 0, 512) : null,
            $ipAddress,
        );
        $this->entityManager->persist($session);

        return ['session' => $session, 'token' => $token];
    }
}
