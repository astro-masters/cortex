<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Domain\Entity;

use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\OutboxMessageRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: OutboxMessageRepository::class)]
#[ORM\Table(name: 'background_task_outbox')]
#[ORM\Index(name: 'idx_background_task_outbox_pending', columns: ['published_at', 'available_at', 'created_at'])]
class OutboxMessage
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'message_class', length: 255)]
    private string $messageClass;

    #[ORM\Column(type: 'text')]
    private string $payload;

    #[ORM\Column(name: 'delivery_attempts')]
    private int $deliveryAttempts = 0;

    #[ORM\Column(name: 'last_error', length: 1000, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(name: 'available_at', type: 'datetime_immutable')]
    private DateTimeImmutable $availableAt;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'published_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $publishedAt = null;

    public function __construct(string $messageClass, string $payload, ?DateTimeImmutable $availableAt = null)
    {
        $this->id = Uuid::v7();
        $this->messageClass = $messageClass;
        $this->payload = $payload;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->availableAt = $availableAt ?? $this->createdAt;
    }

    public function markPublished(): void
    {
        $this->publishedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->lastError = null;
    }

    public function postpone(string $error): void
    {
        ++$this->deliveryAttempts;
        $this->lastError = mb_substr($error, 0, 1000);
        $delay = min(300, 2 ** min($this->deliveryAttempts, 8));
        $this->availableAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->add(new DateInterval('PT'.$delay.'S'));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getMessageClass(): string
    {
        return $this->messageClass;
    }

    public function getPayload(): string
    {
        return $this->payload;
    }

    public function getDeliveryAttempts(): int
    {
        return $this->deliveryAttempts;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getAvailableAt(): DateTimeImmutable
    {
        return $this->availableAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPublishedAt(): ?DateTimeImmutable
    {
        return $this->publishedAt;
    }
}
