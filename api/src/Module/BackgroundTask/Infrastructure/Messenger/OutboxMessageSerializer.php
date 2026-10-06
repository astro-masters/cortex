<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Messenger;

use Cortex\Shared\Application\Message\AsyncMessageInterface;
use LogicException;
use Symfony\Component\Serializer\SerializerInterface;

final readonly class OutboxMessageSerializer
{
    public function __construct(private SerializerInterface $serializer)
    {
    }

    public function serialize(AsyncMessageInterface $message): string
    {
        return $this->serializer->serialize($message, 'json');
    }

    public function deserialize(string $messageClass, string $payload): AsyncMessageInterface
    {
        if (!is_a($messageClass, AsyncMessageInterface::class, true)) {
            throw new LogicException('Тип сообщения outbox не разрешён.');
        }

        /** @var class-string<AsyncMessageInterface> $messageClass */
        return $this->serializer->deserialize($payload, $messageClass, 'json');
    }
}
