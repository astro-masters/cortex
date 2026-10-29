<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Cortex\Module\Identity\Application\Service\RefreshSessionManager;
use Cortex\Module\Identity\Application\Service\UserResourceFactory;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

final readonly class JwtEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private UserRepository $users,
        private RefreshSessionManager $refreshSessions,
        private AuthCookieManager $cookies,
        private UserResourceFactory $resources,
        private RequestStack $requestStack,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            Events::JWT_CREATED => 'onJwtCreated',
            Events::JWT_DECODED => 'onJwtDecoded',
            Events::JWT_INVALID => 'onJwtInvalid',
            Events::JWT_EXPIRED => 'onJwtExpired',
            Events::JWT_NOT_FOUND => 'onJwtNotFound',
            Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccess',
            Events::AUTHENTICATION_FAILURE => 'onAuthenticationFailure',
        ];
    }

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        $event->setResponse(new JsonResponse([
            'type' => 'invalid_credentials',
            'status' => 401,
            'detail' => 'Неверный логин или пароль.',
        ], 401));
    }

    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse($this->unauthorized('invalid_token', 'Токен авторизации недействителен.'));
    }

    private function unauthorized(string $type, string $detail): JsonResponse
    {
        return new JsonResponse([
            'type' => $type,
            'status' => 401,
            'detail' => $detail,
        ], 401);
    }

    public function onJwtExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse($this->unauthorized('expired_token', 'Сессия авторизации истекла.'));
    }

    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse($this->unauthorized('authentication_required', 'Требуется авторизация.'));
    }

    public function onJwtCreated(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }
        $payload = $event->getData();
        $payload['user_id'] = $user->getId()->toRfc4122();
        $payload['auth_version'] = $user->getAuthVersion();
        $payload['jti'] = Uuid::v7()->toRfc4122();
        $event->setData($payload);
    }

    public function onJwtDecoded(JWTDecodedEvent $event): void
    {
        $payload = $event->getPayload();
        $userId = $payload['user_id'] ?? null;
        $authVersion = $payload['auth_version'] ?? null;
        if (!is_string($userId) || !is_int($authVersion)) {
            $event->markAsInvalid();

            return;
        }

        $user = $this->users->findById($userId);
        if ($user === null || $user->getStatus() !== UserStatus::Active || $user->getAuthVersion() !== $authVersion) {
            $event->markAsInvalid();
        }
    }

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $token = $event->getData()['token'] ?? null;
        if (is_string($token)) {
            $this->cookies->setAccess($event->getResponse(), $token);
        }
        $created = $this->refreshSessions->create($user, $request?->headers->get('User-Agent'), $request?->getClientIp());
        $user->markLoggedIn();
        $this->refreshSessions->flush();

        $csrf = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->cookies->setRefresh($event->getResponse(), $created['token']);
        $this->cookies->setCsrf($event->getResponse(), $csrf);
        $event->setData(['user' => $this->resources->create($user)]);
    }
}
