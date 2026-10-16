<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Domain\Entity;

use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'catalog_product')]
#[ORM\UniqueConstraint(name: 'uniq_catalog_product_identity', columns: ['identity_key'])]
#[ORM\Index(name: 'idx_catalog_product_normalized_title', columns: ['normalized_title'])]
class Product
{
    #[ORM\Id, ORM\Column(type: 'bigint'), ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?string $id = null;

    #[ORM\Column(length: 2000)]
    private string $title;

    #[ORM\Column(name: 'normalized_title', length: 2000)]
    private string $normalizedTitle;

    #[ORM\Column(name: 'identity_key', length: 64, unique: true)]
    private string $identityKey;

    #[ORM\ManyToOne(targetEntity: MeasurementUnit::class)]
    #[ORM\JoinColumn(name: 'metric_id', nullable: false, onDelete: 'RESTRICT')]
    private MeasurementUnit $metric;

    #[ORM\Column(name: 'metric_rate', type: 'decimal', precision: 18, scale: 6)]
    private string $metricRate;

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

    public function __construct(string $title, string $normalizedTitle, string $identityKey, MeasurementUnit $metric, string $metricRate, User $actor)
    {
        $this->title = $title;
        $this->normalizedTitle = $normalizedTitle;
        $this->identityKey = $identityKey;
        $this->metric = $metric;
        $this->metricRate = $metricRate;
        $this->userCreated = $actor;
        $this->userUpdated = $actor;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getNormalizedTitle(): string
    {
        return $this->normalizedTitle;
    }

    public function getIdentityKey(): string
    {
        return $this->identityKey;
    }

    public function getMetric(): MeasurementUnit
    {
        return $this->metric;
    }

    public function getMetricRate(): string
    {
        return $this->metricRate;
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

    public function update(string $title, string $normalizedTitle, string $identityKey, string $metricRate, User $actor): void
    {
        $this->title = $title;
        $this->normalizedTitle = $normalizedTitle;
        $this->identityKey = $identityKey;
        $this->metricRate = $metricRate;
        $this->userUpdated = $actor;
        $this->updatedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function delete(User $actor): void
    {
        if ($this->deletedAt !== null) {
            return;
        }
        $this->deletedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->userUpdated = $actor;
        $this->updatedAt = $this->deletedAt;
    }
}
