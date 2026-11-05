<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Domain\Entity;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Cortex\Module\Project\Domain\Entity\Contract;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WarehouseRepository::class)]
#[ORM\Table(name: 'inventory_warehouse')]
#[ORM\UniqueConstraint(name: 'uniq_inventory_warehouse_contract_title', columns: ['contract_id', 'title'])]
class Warehouse
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;
    #[ORM\ManyToOne(targetEntity: Contract::class)]
    #[ORM\JoinColumn(name: 'contract_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Contract $contract;
    #[ORM\Column(length: 255)]
    private string $title;
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;
    #[ORM\Column(length: 1000)]
    private string $address;
    #[ORM\Column(type: 'decimal', precision: 9, scale: 6, nullable: true)]
    private ?string $latitude;
    #[ORM\Column(type: 'decimal', precision: 9, scale: 6, nullable: true)]
    private ?string $longitude;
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
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_responsible_id', nullable: false, onDelete: 'RESTRICT')]
    private ?User $userResponsible = null;
    #[ORM\Column(name: 'deleted_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function __construct(string $title, ?string $description, string $address, ?string $latitude, ?string $longitude, User $actor, ?Contract $contract = null, ?User $responsible = null)
    {
        $this->contract = $contract;
        $this->title = $title;
        $this->description = $description;
        $this->address = $address;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->userResponsible = $responsible ?? $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getContract(): ?Contract
    {
        return $this->contract;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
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

    public function getUserResponsible(): ?User
    {
        return $this->userResponsible;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function update(string $title, ?string $description, string $address, ?string $latitude, ?string $longitude, User $actor, ?Contract $contract, ?User $responsible): void
    {
        if ($this->deletedAt !== null) {
            throw new \DomainException('Удалённый склад нельзя изменить.');
        }
        $this->title = $title;
        $this->contract = $contract;
        $this->description = $description;
        $this->address = $address;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->userUpdated = $actor;
        $this->userResponsible = $responsible;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function delete(User $actor): void
    {
        if ($this->deletedAt === null) {
            $this->deletedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $this->updatedAt = $this->deletedAt;
            $this->userUpdated = $actor;
        }
    }
}
