<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Domain\Entity;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: ContractRepository::class)]
#[ORM\Table(name: 'project_contract')]
class Contract
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $number;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', nullable: false, onDelete: 'RESTRICT')]
    private Customer $customer;

    #[ORM\Column(length: 1000)]
    private string $address;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 9, scale: 6, nullable: true)]
    private ?string $latitude;

    #[ORM\Column(type: 'decimal', precision: 9, scale: 6, nullable: true)]
    private ?string $longitude;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'responsible_id', nullable: false, onDelete: 'RESTRICT')]
    private User $responsible;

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

    #[ORM\Column(length: 16, options: ['default' => 'active'])]
    private string $status = 'active';

    #[ORM\Column(name: 'completed_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $completedAt = null;

    public function __construct(
        string $number,
        string $address,
        ?string $latitude,
        ?string $longitude,
        User $responsible,
        User $actor,
        Customer $customer,
        ?string $description = null,
    ) {
        $this->id = Uuid::v7();
        $this->number = $number;
        $this->address = $address;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->responsible = $responsible;
        $this->customer = $customer;
        $this->description = $description;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function getResponsible(): User
    {
        return $this->responsible;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function changeStatus(string $status, User $actor): void
    {
        $this->status = $status;
        $this->completedAt = $status === 'completed' ? new DateTimeImmutable('now', new DateTimeZone('UTC')) : null;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->userUpdated = $actor;
    }

    public function update(
        string $number,
        string $address,
        ?string $latitude,
        ?string $longitude,
        User $responsible,
        User $actor,
        Customer $customer,
        ?string $description = null,
    ): void {
        $this->number = $number;
        $this->address = $address;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->responsible = $responsible;
        $this->customer = $customer;
        $this->description = $description;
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
