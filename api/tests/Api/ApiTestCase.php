<?php

declare(strict_types=1);

namespace Cortex\Tests\Api;

use ApiPlatform\Test\ApiTestCase as BaseApiTestCase;
use ApiPlatform\Test\Client;
use Cortex\Kernel;
use Cortex\Tests\Traits\HasAppTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Для автоматического отката подключите DatabaseTransactions в тестовом классе.
 */
abstract class ApiTestCase extends BaseApiTestCase
{
    use HasAppTestCase;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient(defaultOptions: [
            'base_uri' => 'https://localhost',
            'headers' => ['accept' => 'application/json'],
        ]);
        $this->client->disableReboot();
        $this->setUpApplication();
        $this->execUpDatabaseTransactions();
    }

    protected function tearDown(): void
    {
        try {
            $this->execDownDatabaseTransactions();
        } finally {
            try {
                $this->tearDownApplication();
            } finally {
                parent::tearDown();
            }
        }
    }

    private function execUpDatabaseTransactions(): void
    {
        if (method_exists($this, 'setUpDatabaseTransactions')) {
            $this->setUpDatabaseTransactions();
        }
    }

    private function execDownDatabaseTransactions(): void
    {
        if (method_exists($this, 'tearDownDatabaseTransactions')) {
            $this->tearDownDatabaseTransactions();
        }
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    protected function post(string $uri, array $data = [], array $headers = []): ResponseInterface
    {
        return $this->requestJson(Request::METHOD_POST, $uri, $data, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    protected function get(string $uri, array $headers = []): ResponseInterface
    {
        return $this->client->request(Request::METHOD_GET, $uri, ['headers' => $headers]);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    protected function put(string $uri, array $data = [], array $headers = []): ResponseInterface
    {
        return $this->requestJson(Request::METHOD_PUT, $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    protected function patch(string $uri, array $data = [], array $headers = []): ResponseInterface
    {
        return $this->requestJson(
            Request::METHOD_PATCH,
            $uri,
            $data,
            $headers + ['content-type' => 'application/merge-patch+json'],
        );
    }

    /**
     * @param array<string, string> $headers
     */
    protected function delete(string $uri, array $headers = []): ResponseInterface
    {
        return $this->client->request(Request::METHOD_DELETE, $uri, ['headers' => $headers]);
    }

    public static function assertStatus(ResponseInterface $response, int $expectedStatus): void
    {
        self::assertSame(
            $expectedStatus,
            $response->getStatusCode(),
            sprintf(
                "Ожидался HTTP %d, получен HTTP %d.\n%s",
                $expectedStatus,
                $response->getStatusCode(),
                $response->getContent(false),
            ),
        );
    }

    public static function assertOk(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_OK);
    }

    public static function assertCreated(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_CREATED);
    }

    public static function assertNoContent(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_NO_CONTENT);
        self::assertSame('', $response->getContent(false), 'Для HTTP 204 тело ответа должно быть пустым.');
    }

    public static function assertUnauthorized(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    public static function assertForbidden(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_FORBIDDEN);
    }

    public static function assertNotFound(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_NOT_FOUND);
    }

    public static function assertUnprocessable(ResponseInterface $response): void
    {
        self::assertStatus($response, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public static function assertCreate(ResponseInterface $response): void
    {
        self::assertCreated($response);
    }

    public static function assertDelete(ResponseInterface $response): void
    {
        self::assertNoContent($response);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    private function requestJson(string $method, string $uri, array $data, array $headers): ResponseInterface
    {
        return $this->client->request($method, $uri, [
            'headers' => $headers,
            'json' => $data,
        ]);
    }

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }
}
