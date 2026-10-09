<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RoleRepository::class)]
#[ORM\Table(name: 'identity_role')]
class Role
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100, unique: true)]
    private string $code;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column]
    private bool $system;

    /** @var Collection<int, Permission> */
    #[ORM\ManyToMany(targetEntity: Permission::class)]
    #[ORM\JoinTable(name: 'identity_role_permission')]
    private Collection $permissions;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(string $code, string $name, bool $system = false)
    {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->name = $name;
        $this->system = $system;
        $this->permissions = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isSystem(): bool
    {
        return $this->system;
    }

    /** @return Collection<int, Permission> */
    public function getPermissions(): Collection
    {
        return $this->permissions;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /** @param iterable<Permission> $permissions */
    public function replacePermissions(iterable $permissions): void
    {
        $this->permissions->clear();
        foreach ($permissions as $permission) {
            $this->permissions->add($permission);
        }
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function hasPermission(string $code): bool
    {
        foreach ($this->permissions as $permission) {
            if ($permission->getCode() === $code) {
                return true;
            }
        }

        return false;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): Role
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): Role
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

}
