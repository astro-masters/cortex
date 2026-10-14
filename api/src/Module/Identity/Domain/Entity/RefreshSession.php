<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use Cortex\Module\Identity\Infrastructure\Doctrine\RefreshSessionRepository;
use DateTimeImmutable;
use DateTimeZone;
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

    #[ORM\Column(name: 'expires_at', type: 'datetime_immutable')]
    private DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'revoked_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $revokedAt = null;

    #[ORM\Column(name: 'replaced_by_id', type: 'uuid', nullable: true)]
    private ?Uuid $replacedById = null;

    #[ORM\Column(name: 'user_agent', length: 512, nullable: true)]
    private ?string $userAgent;

    #[ORM\Column(name: 'ip_address', length: 45, nullable: true)]
    private ?string $ipAddress;

    #[ORM\Column(name: 'last_used_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $lastUsedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        User $user,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        ?string $userAgent,
        ?string $ipAddress,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->userAgent = $userAgent;
        $this->ipAddress = $ipAddress;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function isActive(DateTimeImmutable $now): bool
    {
        return $this->revokedAt === null && $this->expiresAt > $now;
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
        $this->revokedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->replacedById = $replacedById;
        $this->lastUsedAt = $this->revokedAt;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): RefreshSession
    {
        $this->tokenHash = $tokenHash;

        return $this;
    }

    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTimeImmutable $expiresAt): RefreshSession
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getRevokedAt(): ?DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function setRevokedAt(?DateTimeImmutable $revokedAt): RefreshSession
    {
        $this->revokedAt = $revokedAt;

        return $this;
    }

    public function getReplacedById(): ?Uuid
    {
        return $this->replacedById;
    }

    public function setReplacedById(?Uuid $replacedById): RefreshSession
    {
        $this->replacedById = $replacedById;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): RefreshSession
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): RefreshSession
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    public function getLastUsedAt(): ?DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function setLastUsedAt(?DateTimeImmutable $lastUsedAt): RefreshSession
    {
        $this->lastUsedAt = $lastUsedAt;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): RefreshSession
    {
        $this->createdAt = $createdAt;

        return $this;
    }

}
