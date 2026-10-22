<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Http;

use Cortex\Module\Identity\Infrastructure\Security\AuthCookieManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class CsrfRequestSubscriber implements EventSubscriberInterface
{
    private const array SAFE_METHODS = [Request::METHOD_GET, Request::METHOD_HEAD, Request::METHOD_OPTIONS];
    private const array PUBLIC_PATHS = ['/auth/login', '/auth/refresh', '/auth/password-reset/request', '/auth/password-reset/confirm'];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 20]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        if (in_array($request->getMethod(), self::SAFE_METHODS, true) || in_array($request->getPathInfo(), self::PUBLIC_PATHS, true)) {
            return;
        }

        $cookie = $request->cookies->get(AuthCookieManager::CSRF_COOKIE);
        $header = $request->headers->get('X-CSRF-Token');
        if (!is_string($cookie) || !is_string($header) || !hash_equals($cookie, $header)) {
            $event->setResponse(new JsonResponse([
                'type' => 'invalid_csrf_token',
                'status' => 403,
                'detail' => 'Некорректный CSRF-токен.',
            ], 403));
        }
    }
}
