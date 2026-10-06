<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\BackgroundTask;

use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\BackgroundTask\Infrastructure\Messenger\OutboxMessageSerializer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Serializer;

final class OutboxMessageTest extends TestCase
{
    public function testDeliveryFailurePostponesMessage(): void
    {
        $message = new OutboxMessage('ExampleMessage', '{}');
        $availableAt = $message->getAvailableAt();

        $message->postpone('RabbitMQ недоступен.');

        self::assertSame(1, $message->getDeliveryAttempts());
        self::assertSame('RabbitMQ недоступен.', $message->getLastError());
        self::assertTrue($message->getAvailableAt()->isAfter($availableAt));
        self::assertNull($message->getPublishedAt());
    }

    public function testSerializerRejectsMessageOutsideQueueContract(): void
    {
        $serializer = new OutboxMessageSerializer(new Serializer());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Тип сообщения outbox не разрешён.');

        $serializer->deserialize(\stdClass::class, '{}');
    }
}
