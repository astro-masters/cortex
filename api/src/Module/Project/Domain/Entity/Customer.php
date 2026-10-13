<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Domain\Entity;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\Table(name: 'project_customer')]
class Customer
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_created_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userCreated;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_updated_id', nullable: false, onDelete: 'RESTRICT')]
    private User $userUpdated;

    #[ORM\Column(name: 'deleted_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function __construct(string $title, User $actor)
    {
        $this->id = Uuid::v7();
        $this->title = $title;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getUserCreated(): User
    {
        return $this->userCreated;
    }

    public function getUserUpdated(): User
    {
        return $this->userUpdated;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function update(string $title, User $actor): void
    {
        $this->title = $title;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->userUpdated = $actor;
    }

    public function delete(User $actor): void
    {
        if ($this->deletedAt !== null) {
            return;
        }

        $this->deletedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->deletedAt;
        $this->userUpdated = $actor;
    }
}
