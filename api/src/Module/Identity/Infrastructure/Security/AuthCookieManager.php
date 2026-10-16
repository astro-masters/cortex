<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class AuthCookieManager
{
    public const string ACCESS_COOKIE = 'cortex_access';
    public const string REFRESH_COOKIE = 'cortex_refresh';
    public const string CSRF_COOKIE = 'cortex_csrf';
    public const int REFRESH_TTL = 2_592_000;

    public function __construct(
        #[Autowire(env: 'CSRF_COOKIE_DOMAIN')]
        private readonly string $csrfCookieDomain = '',
    ) {
    }

    public function setAccess(Response $response, string $jwt): void
    {
        $response->headers->setCookie($this->cookie(self::ACCESS_COOKIE, $jwt, 900, '/', true));
    }

    private function cookie(string $name, string $value, int $ttl, string $path, bool $httpOnly, ?string $domain = null): Cookie
    {
        return Cookie::create(
            name: $name,
            value: $value,
            expire: time() + $ttl,
            path: $path,
            domain: $domain,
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
        if ($this->csrfCookieDomain !== '') {
            $response->headers->clearCookie(self::CSRF_COOKIE, '/', null, true, false, Cookie::SAMESITE_STRICT);
        }

        $response->headers->setCookie($this->cookie(
            self::CSRF_COOKIE,
            $token,
            self::REFRESH_TTL,
            '/',
            false,
            $this->csrfCookieDomain !== '' ? $this->csrfCookieDomain : null,
        ));
    }

    public function clear(Response $response): void
    {
        $response->headers->clearCookie(self::ACCESS_COOKIE, '/', null, true, true, Cookie::SAMESITE_STRICT);
        $response->headers->clearCookie(self::REFRESH_COOKIE, '/auth/refresh', null, true, true, Cookie::SAMESITE_STRICT);
        if ($this->csrfCookieDomain !== '') {
            $response->headers->clearCookie(self::CSRF_COOKIE, '/', null, true, false, Cookie::SAMESITE_STRICT);
        }
        $response->headers->clearCookie(
            self::CSRF_COOKIE,
            '/',
            $this->csrfCookieDomain !== '' ? $this->csrfCookieDomain : null,
            true,
            true,
            Cookie::SAMESITE_STRICT,
        );
    }
}
