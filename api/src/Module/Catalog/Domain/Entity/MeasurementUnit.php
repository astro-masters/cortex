<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Domain\Entity;

use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MeasurementUnitRepository::class)]
#[ORM\Table(name: 'catalog_measurement_unit')]
#[ORM\UniqueConstraint(name: 'uniq_catalog_measurement_unit_code', columns: ['code'])]
class MeasurementUnit
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\Column(length: 64)]
    private string $code;

    #[ORM\Column(length: 100)]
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

    public function __construct(string $code, string $title, User $actor)
    {
        $this->code = $code;
        $this->title = $title;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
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
        $this->userUpdated = $actor;
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function delete(User $actor): void
    {
        if ($this->deletedAt !== null) {
            return;
        }
        $this->deletedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->userUpdated = $actor;
        $this->touch();
    }
}
