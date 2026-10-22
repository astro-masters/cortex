<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Identity;

use Cortex\Module\BackgroundTask\Domain\Entity\OutboxMessage;
use Cortex\Module\Identity\Application\Message\SendPasswordResetEmail;
use Cortex\Module\Identity\Application\Message\DeletePasswordResetLink;
use Cortex\Module\Identity\Application\MessageHandler\DeletePasswordResetLinkHandler;
use Cortex\Module\Identity\Application\MessageHandler\SendPasswordResetEmailHandler;
use Cortex\Module\Identity\Application\Service\PasswordResetTokenSigner;
use Cortex\Module\Identity\Domain\Entity\PasswordResetLink;
use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

final class PasswordResetTest extends IdentityApiTestCase
{
    public function testRequestDoesNotRevealAccountAndQueuesOnlyLinkId(): void
    {
        $user = $this->createUser();
        $known = $this->post('/auth/password-reset/request', ['method' => 'phone', 'contact' => $user->getPhone()]);
        $unknown = $this->post('/auth/password-reset/request', ['method' => 'email', 'contact' => 'unknown@example.com']);

        self::assertStatus($known, Response::HTTP_ACCEPTED);
        self::assertStatus($unknown, Response::HTTP_ACCEPTED);
        self::assertSame($known->toArray(), $unknown->toArray());

        $link = $this->service(PasswordResetLinkRepository::class)->findLatestForUser($user);
        self::assertNotNull($link);
        self::assertTrue($link->isActive(new DateTimeImmutable('now', new DateTimeZone('UTC'))));

        $outbox = $this->repo(OutboxMessage::class)->findOneBy(['messageClass' => SendPasswordResetEmail::class]);
        self::assertNotNull($outbox);
        self::assertStringContainsString($link->getId()->toRfc4122(), $outbox->getPayload());
        $token = $this->service(PasswordResetTokenSigner::class)->token($link);
        self::assertStringNotContainsString($token, $outbox->getPayload());
        $cleanup = $this->repo(OutboxMessage::class)->findOneBy(['messageClass' => DeletePasswordResetLink::class]);
        self::assertNotNull($cleanup);
        self::assertSame(
            $link->getExpiresAt()->modify('+30 days')->format('Y-m-d H:i:s'),
            $cleanup->getAvailableAt()->format('Y-m-d H:i:s'),
        );

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::callback(
            static fn (RawMessage $message): bool => $message instanceof TemplatedEmail
                && $message->getTo()[0]->getAddress() === $user->getEmail()
                && $message->getTextTemplate() === 'emails/password_reset.txt.twig'
                && $message->getHtmlTemplate() === 'emails/password_reset.html.twig'
                && ($message->getContext()['resetUrl'] ?? null) === 'https://cortex.local/login/reset-password?token='.$token,
        ));
        $handler = new SendPasswordResetEmailHandler(
            $this->service(PasswordResetLinkRepository::class),
            $this->service(PasswordResetTokenSigner::class),
            $mailer,
            'noreply@cortex.local',
            'https://cortex.local/login/reset-password',
        );
        $handler(new SendPasswordResetEmail($link->getId()->toRfc4122()));
    }

    public function testLinkExpiresAfterTwoHoursAndCanChangePasswordOnlyOnce(): void
    {
        $user = $this->createUser();
        self::assertOk($this->login($user));
        self::assertStatus($this->post('/auth/password-reset/request', ['method' => 'email', 'contact' => $user->getEmail()]), Response::HTTP_ACCEPTED);
        $link = $this->service(PasswordResetLinkRepository::class)->findLatestForUser($user);
        self::assertNotNull($link);
        $token = $this->service(PasswordResetTokenSigner::class)->token($link);

        self::assertTrue($link->isActive($link->getCreatedAt()->modify('+1 hour 59 minutes')));
        self::assertFalse($link->isActive($link->getCreatedAt()->modify('+2 hours')));

        $confirmed = $this->post('/auth/password-reset/confirm', ['token' => $token, 'newPassword' => 'New-password-456']);
        self::assertNoContent($confirmed);
        self::assertUnprocessable($this->post('/auth/password-reset/confirm', ['token' => $token, 'newPassword' => 'Another-password-789']));
        self::assertUnauthorized($this->get('/auth/me'));
        self::assertUnauthorized($this->login($user, self::PASSWORD));
        self::assertOk($this->login($user, 'New-password-456'));
    }

    public function testExpiredLinkAndInvalidSignatureAreRejected(): void
    {
        $user = $this->createUser();
        $this->post('/auth/password-reset/request', ['method' => 'email', 'contact' => $user->getEmail()]);
        $link = $this->service(PasswordResetLinkRepository::class)->findLatestForUser($user);
        self::assertNotNull($link);
        $token = $this->service(PasswordResetTokenSigner::class)->token($link);

        self::assertUnprocessable($this->post('/auth/password-reset/confirm', [
            'token' => substr($token, 0, -1).(str_ends_with($token, '0') ? '1' : '0'),
            'newPassword' => 'New-password-456',
        ]));

        $this->em()->createQuery('UPDATE '.PasswordResetLink::class.' link SET link.expiresAt = :expired WHERE link.id = :id')
            ->setParameter('expired', new DateTimeImmutable('-1 second', new DateTimeZone('UTC')))
            ->setParameter('id', $link->getId())
            ->execute();
        $this->em()->clear();

        self::assertUnprocessable($this->post('/auth/password-reset/confirm', [
            'token' => $token,
            'newPassword' => 'New-password-456',
        ]));
    }

    public function testCleanupRemovesLinksExpiredMoreThanThirtyDaysAgo(): void
    {
        $user = $this->createUser();
        $this->post('/auth/password-reset/request', ['method' => 'email', 'contact' => $user->getEmail()]);
        $link = $this->service(PasswordResetLinkRepository::class)->findLatestForUser($user);
        self::assertNotNull($link);

        $this->em()->createQuery('UPDATE '.PasswordResetLink::class.' link SET link.expiresAt = :expired WHERE link.id = :id')
            ->setParameter('expired', new DateTimeImmutable('-31 days', new DateTimeZone('UTC')))
            ->setParameter('id', $link->getId())
            ->execute();
        $this->em()->clear();

        $handler = new DeletePasswordResetLinkHandler($this->service(PasswordResetLinkRepository::class));
        $handler(new DeletePasswordResetLink($link->getId()->toRfc4122()));
        self::assertNull($this->repo(PasswordResetLink::class)->find($link->getId()));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }
}
