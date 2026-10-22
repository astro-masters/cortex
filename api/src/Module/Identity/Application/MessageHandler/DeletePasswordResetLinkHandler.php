<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\MessageHandler;

use Cortex\Module\Identity\Application\Message\DeletePasswordResetLink;
use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class DeletePasswordResetLinkHandler
{
    public function __construct(private PasswordResetLinkRepository $links)
    {
    }

    public function __invoke(DeletePasswordResetLink $message): void
    {
        if (!Uuid::isValid($message->linkId)) {
            return;
        }

        $cutoff = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->sub(new DateInterval('P30D'));
        $this->links->deleteStaleById($message->linkId, $cutoff);
    }
}
