<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class AuthCookieManager
{
    public const string ACCESS_COOKIE = 'cortex_access';
    public const string REFRESH_COOKIE = 'cortex_refresh';
    public const string CSRF_COOKIE = 'cortex_csrf';
    public const int REFRESH_TTL = 2_592_000;

    public function setAccess(Response $response, string $jwt): void
    {
        $response->headers->setCookie($this->cookie(self::ACCESS_COOKIE, $jwt, 900, '/', true));
    }

    private function cookie(string $name, string $value, int $ttl, string $path, bool $httpOnly): Cookie
    {
        return Cookie::create(
            name: $name,
            value: $value,
            expire: time() + $ttl,
            path: $path,
            secure: true,
            httpOnly: $httpOnly,
            sameSite: Cookie::SAMESITE_STRICT,
        );
    }

    public function setRefresh(Response $response, string $token): void
    {
        $response->headers->setCookie($this->cookie(self::REFRESH_COOKIE, $token, self::REFRESH_TTL, '/auth/refresh', true));
    }

    public function setCsrf(Response $response, string $token): void
    {
        $response->headers->setCookie($this->cookie(self::CSRF_COOKIE, $token, self::REFRESH_TTL, '/', false));
    }

    public function clear(Response $response): void
    {
        foreach ([self::ACCESS_COOKIE => '/', self::REFRESH_COOKIE => '/auth/refresh', self::CSRF_COOKIE => '/'] as $name => $path) {
            $response->headers->clearCookie($name, $path, null, true, true, Cookie::SAMESITE_STRICT);
        }
    }
}
