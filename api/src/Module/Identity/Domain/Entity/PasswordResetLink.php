<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PasswordResetLinkRepository::class)]
#[ORM\Table(name: 'identity_password_reset_link')]
#[ORM\Index(name: 'idx_password_reset_user_created', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'idx_password_reset_expires', columns: ['expires_at'])]
class PasswordResetLink
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'expires_at', type: 'datetime_immutable')]
    private DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'used_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $usedAt = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(User $user, DateTimeImmutable $now)
    {
        $this->id = Uuid::v4();
        $this->user = $user;
        $this->createdAt = $now;
        $this->expiresAt = $now->modify('+2 hours');
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isActive(DateTimeImmutable $now): bool
    {
        return $this->usedAt === null && $this->expiresAt > $now;
    }

    public function consume(DateTimeImmutable $now): void
    {
        $this->usedAt = $now;
    }
}
