<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Application\Service;

use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\BackgroundTask\Infrastructure\Messenger\OutboxMessageSerializer;
use Cortex\Shared\Application\Message\AsyncMessageInterface;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

readonly class OutboxPublisher
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OutboxMessageSerializer $serializer,
    ) {
    }

    public function enqueue(AsyncMessageInterface $message, ?DateTimeImmutable $availableAt = null): OutboxMessage
    {
        $outbox = new OutboxMessage($message::class, $this->serializer->serialize($message), $availableAt);
        $this->entityManager->persist($outbox);

        return $outbox;
    }
}
