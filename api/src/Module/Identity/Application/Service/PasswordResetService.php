<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\BackgroundTask\Application\Service\OutboxPublisher;
use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Identity\Application\Message\SendPasswordResetEmail;
use Cortex\Module\Identity\Application\Message\DeletePasswordResetLink;
use Cortex\Module\Identity\Domain\Entity\PasswordResetLink;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\PasswordResetLinkRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

final readonly class PasswordResetService
{
    public function __construct(
        private UserRepository $users,
        private PasswordResetLinkRepository $links,
        private EmailNormalizer $emails,
        private PhoneNormalizer $phones,
        private PasswordResetTokenSigner $signer,
        private UserManager $userManager,
        private OutboxPublisher $outbox,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function request(string $method, string $contact): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->links->deleteStale($now->sub(new DateInterval('P30D')));

        try {
            $user = match ($method) {
                'email' => $this->users->findByEmail($this->emails->normalize($contact)),
                'phone' => $this->users->findByPhone($this->phones->normalize($contact)),
                default => throw new InvalidArgumentException('Выберите email или телефон.'),
            };
        } catch (InvalidArgumentException $exception) {
            throw new IdentityException($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_error');
        }

        if ($user === null || $user->getStatus() !== UserStatus::Active) {
            return;
        }

        $this->entityManager->wrapInTransaction(function () use ($user, $now): void {
            $this->entityManager->lock($user, LockMode::PESSIMISTIC_WRITE);
            $latest = $this->links->findLatestForUser($user);
            if ($latest !== null && $latest->getCreatedAt() > $now->sub(new DateInterval('PT5M'))) {
                return;
            }

            $this->links->consumeActiveForUser($user, $now);
            $link = new PasswordResetLink($user, $now);
            $this->entityManager->persist($link);
            $this->outbox->enqueue(new SendPasswordResetEmail($link->getId()->toRfc4122()));
            $this->outbox->enqueue(
                new DeletePasswordResetLink($link->getId()->toRfc4122()),
                $link->getExpiresAt()->add(new DateInterval('P30D')),
            );
        });
    }

    public function confirm(string $token, string $newPassword): void
    {
        $id = $this->signer->idFromToken($token);
        if ($id === null) {
            throw $this->invalidToken();
        }

        $this->entityManager->wrapInTransaction(function () use ($id, $token, $newPassword): void {
            $link = $this->links->find($id);
            if ($link === null) {
                throw $this->invalidToken();
            }

            $this->entityManager->lock($link->getUser(), LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($link, LockMode::PESSIMISTIC_WRITE);
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            if ($link->getUser()->getStatus() !== UserStatus::Active || !$this->signer->isValid($token, $link) || !$link->isActive($now)) {
                throw $this->invalidToken();
            }

            $link->consume($now);
            $this->userManager->changePassword($link->getUser(), $newPassword);
        });
    }

    private function invalidToken(): IdentityException
    {
        return new IdentityException('Ссылка недействительна или срок действия истёк.', Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_password_reset_token');
    }
}
