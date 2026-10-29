<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'identity_user')]
#[ORM\UniqueConstraint(name: 'uniq_identity_user_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_identity_user_phone', columns: ['phone'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 254)]
    private string $email;

    #[ORM\Column(length: 16)]
    private string $phone;

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column(length: 255)]
    private string $fio;

    #[ORM\Column(name: 'work_position', length: 255)]
    private string $workPosition;

    #[ORM\Column(enumType: UserStatus::class)]
    private UserStatus $status;

    #[ORM\Column(name: 'auth_version')]
    private int $authVersion = 1;

    /** @var Collection<int, Role> */
    #[ORM\ManyToMany(targetEntity: Role::class)]
    #[ORM\JoinTable(name: 'identity_user_role')]
    private Collection $roles;

    #[ORM\Column(name: 'last_login_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(name: 'deleted_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(
        string $email,
        string $phone,
        string $passwordHash,
        string $fio,
        string $workPosition,
    ) {
        $this->id = Uuid::v7();
        $this->email = $email;
        $this->phone = $phone;
        $this->password = $passwordHash;
        $this->fio = $fio;
        $this->workPosition = $workPosition;
        $this->status = UserStatus::Active;
        $this->roles = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getFio(): string
    {
        return $this->fio;
    }

    public function getWorkPosition(): string
    {
        return $this->workPosition;
    }

    public function getStatus(): UserStatus
    {
        return $this->status;
    }

    public function getAuthVersion(): int
    {
        return $this->authVersion;
    }

    public function getLastLoginAt(): ?DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function softDelete(): void
    {
        $this->deletedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->block();
    }

    public function restore(): void
    {
        $this->deletedAt = null;
        $this->activate();
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getUserIdentifier(): string
    {
        assert($this->email !== '');

        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        foreach ($this->roles as $role) {
            $roles[] = $role->getCode();
        }

        return array_values(array_unique($roles));
    }

    /** @return Collection<int, Role> */
    public function getRoleEntities(): Collection
    {
        return $this->roles;
    }

    public function hasPermission(string $code): bool
    {
        foreach ($this->roles as $role) {
            if ($role->hasPermission($code)) {
                return true;
            }
        }

        return false;
    }

    public function hasRole(string $code): bool
    {
        foreach ($this->roles as $role) {
            if ($role->getCode() === $code) {
                return true;
            }
        }

        return false;
    }

    /** @param iterable<Role> $roles */
    public function replaceRoles(iterable $roles): void
    {
        $this->roles->clear();
        foreach ($roles as $role) {
            $this->roles->add($role);
        }
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function updateProfile(string $email, string $phone, string $fio, string $workPosition): void
    {
        $this->email = $email;
        $this->phone = $phone;
        $this->fio = $fio;
        $this->workPosition = $workPosition;
        $this->touch();
    }

    public function changePassword(string $passwordHash): void
    {
        $this->password = $passwordHash;
        ++$this->authVersion;
        $this->touch();
    }

    public function upgradePassword(string $passwordHash): void
    {
        $this->password = $passwordHash;
        $this->touch();
    }

    public function block(): void
    {
        if ($this->status === UserStatus::Blocked) {
            return;
        }
        $this->status = UserStatus::Blocked;
        ++$this->authVersion;
        $this->touch();
    }

    public function activate(): void
    {
        if ($this->status === UserStatus::Active) {
            return;
        }
        $this->status = UserStatus::Active;
        ++$this->authVersion;
        $this->touch();
    }

    public function markLoggedIn(): void
    {
        $this->lastLoginAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->touch();
    }

    public function revokeTokens(): void
    {
        ++$this->authVersion;
        $this->touch();
    }

    public function eraseCredentials(): void
    {
    }
}
