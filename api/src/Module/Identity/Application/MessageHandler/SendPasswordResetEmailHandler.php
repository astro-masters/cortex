<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\MessageHandler;

use Cortex\Module\Identity\Application\Message\SendPasswordResetEmail;
use Cortex\Module\Identity\Application\Service\PasswordResetTokenSigner;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class SendPasswordResetEmailHandler
{
    public function __construct(
        private PasswordResetLinkRepository $links,
        private PasswordResetTokenSigner $signer,
        private MailerInterface $mailer,
        #[Autowire(env: 'MAIL_FROM_ADDRESS')] private string $fromAddress,
        #[Autowire(env: 'PASSWORD_RESET_URL')] private string $resetUrl,
    ) {
    }

    public function __invoke(SendPasswordResetEmail $message): void
    {
        if (!Uuid::isValid($message->linkId)) {
            return;
        }

        $link = $this->links->find(Uuid::fromString($message->linkId));
        if ($link === null || $link->getUser()->getStatus() !== UserStatus::Active || !$link->isActive(new DateTimeImmutable('now', new DateTimeZone('UTC')))) {
            return;
        }

        $url = $this->resetUrl.'?token='.rawurlencode($this->signer->token($link));
        $email = (new TemplatedEmail())
            ->from($this->fromAddress)
            ->to($link->getUser()->getEmail())
            ->subject('Восстановление доступа к Cortex')
            ->htmlTemplate('emails/password_reset.html.twig')
            ->textTemplate('emails/password_reset.txt.twig')
            ->context(['resetUrl' => $url]);

        $this->mailer->send($email);
    }
}
