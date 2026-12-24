<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Identity;

use Cortex\Module\Identity\Infrastructure\Security\AuthCookieManager;
use Symfony\Component\BrowserKit\Cookie;

final class AuthenticationTest extends IdentityApiTestCase
{
    public function testProtectedEndpointRequiresAuthentication(): void
    {
        $response = $this->get('/auth/me');

        self::assertUnauthorized($response);
        self::assertSame('authentication_required', $response->toArray(false)['type']);
    }

    public function testLoginMeRefreshAndLogoutLifecycle(): void
    {
        $user = $this->createUser();

        $login = $this->login($user);

        self::assertOk($login);
        self::assertSame($user->getEmail(), $login->toArray()['user']['email']);
        $accessCookie = $this->client->getCookieJar()->get(AuthCookieManager::ACCESS_COOKIE, '/', 'localhost');
        self::assertNotNull($accessCookie);
        self::assertTrue($accessCookie->isSecure());
        self::assertTrue($accessCookie->isHttpOnly());
        self::assertSame('strict', $accessCookie->getSameSite());
        self::assertNotNull($this->client->getCookieJar()->get(AuthCookieManager::REFRESH_COOKIE, '/auth/refresh', 'localhost'));
        $csrfCookie = $this->client->getCookieJar()->get(AuthCookieManager::CSRF_COOKIE, '/', 'localhost');
        self::assertNotNull($csrfCookie);
        self::assertFalse($csrfCookie->isHttpOnly());

        $me = $this->get('/auth/me');
        self::assertOk($me);
        self::assertSame($user->getId()->toRfc4122(), $me->toArray()['user']['id']);

        $refreshTokenBefore = $this->client->getCookieJar()
            ->get(AuthCookieManager::REFRESH_COOKIE, '/auth/refresh', 'localhost')
            ?->getValue();
        $csrfTokenBefore = $csrfCookie->getValue();
        $refresh = $this->post('/auth/refresh');
        self::assertOk($refresh);
        self::assertNotSame(
            $refreshTokenBefore,
            $this->client->getCookieJar()
                ->get(AuthCookieManager::REFRESH_COOKIE, '/auth/refresh', 'localhost')
                ?->getValue(),
        );
        self::assertNotSame(
            $csrfTokenBefore,
            $this->client->getCookieJar()->get(AuthCookieManager::CSRF_COOKIE, '/', 'localhost')?->getValue(),
        );
        self::assertNotNull($this->client->getCookieJar()->get(AuthCookieManager::ACCESS_COOKIE, '/', 'localhost'));

        $logout = $this->post('/auth/logout', headers: $this->csrfHeaders());
        self::assertNoContent($logout);
        self::assertNull($this->client->getCookieJar()->get(AuthCookieManager::ACCESS_COOKIE, '/', 'localhost'));

        self::assertUnauthorized($this->get('/auth/me'));
    }

    public function testInvalidCredentialsAreRejected(): void
    {
        $user = $this->createUser();

        $response = $this->login($user, 'wrong-password');

        self::assertUnauthorized($response);
        self::assertSame('invalid_credentials', $response->toArray(false)['type']);
    }

    public function testInvalidJwtCookieIsRejected(): void
    {
        $this->client->getCookieJar()->set(
            new Cookie(
                AuthCookieManager::ACCESS_COOKIE,
                'invalid-jwt',
                path: '/',
                domain: 'localhost',
                secure: true,
                httponly: true,
                samesite: 'strict',
            )
        );

        $response = $this->get('/auth/me');

        self::assertUnauthorized($response);
        self::assertSame('invalid_token', $response->toArray(false)['type']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
    }
}
