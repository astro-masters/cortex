<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use Carbon\CarbonImmutable;
use Cortex\Module\Identity\Infrastructure\Doctrine\RefreshSessionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RefreshSessionRepository::class)]
#[ORM\Table(name: 'identity_refresh_session')]
#[ORM\Index(name: 'idx_refresh_session_user', columns: ['user_id'])]
class RefreshSession
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'token_hash', length: 64, unique: true)]
    private string $tokenHash;

    #[ORM\Column(name: 'expires_at', type: 'carbon_immutable')]
    private CarbonImmutable $expiresAt;

    #[ORM\Column(name: 'revoked_at', type: 'carbon_immutable', nullable: true)]
    private ?CarbonImmutable $revokedAt = null;

    #[ORM\Column(name: 'replaced_by_id', type: 'uuid', nullable: true)]
    private ?Uuid $replacedById = null;

    #[ORM\Column(name: 'user_agent', length: 512, nullable: true)]
    private ?string $userAgent;

    #[ORM\Column(name: 'ip_address', length: 45, nullable: true)]
    private ?string $ipAddress;

    #[ORM\Column(name: 'last_used_at', type: 'carbon_immutable', nullable: true)]
    private ?CarbonImmutable $lastUsedAt = null;

    #[ORM\Column(type: 'carbon_immutable')]
    private CarbonImmutable $createdAt;

    public function __construct(
        User $user,
        string $tokenHash,
        CarbonImmutable $expiresAt,
        ?string $userAgent,
        ?string $ipAddress,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->userAgent = $userAgent;
        $this->ipAddress = $ipAddress;
        $this->createdAt = CarbonImmutable::now('UTC');
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function isActive(CarbonImmutable $now): bool
    {
        return $this->revokedAt === null && $this->expiresAt->isAfter($now);
    }

    public function isRevoked(): bool
    {
        return $this->revokedAt !== null;
    }

    public function revoke(?Uuid $replacedById = null): void
    {
        if ($this->revokedAt !== null) {
            return;
        }
        $this->revokedAt = CarbonImmutable::now('UTC');
        $this->replacedById = $replacedById;
        $this->lastUsedAt = $this->revokedAt;
    }
}
