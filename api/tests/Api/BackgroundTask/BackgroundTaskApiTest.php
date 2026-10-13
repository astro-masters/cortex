<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\BackgroundTask;

use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Infrastructure\Security\AuthCookieManager;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

final class BackgroundTaskApiTest extends IdentityApiTestCase
{
    private User $user;

    public function testRequesterCanReadTaskAndCreatePrivateSubscription(): void
    {
        $task = $this->createTask();

        $response = $this->get('/background-tasks/'.$task->getId()->toRfc4122());
        self::assertOk($response);
        self::assertSame('estimate.import', $response->toArray()['type']);

        $subscription = $this->post(
            '/background-tasks/'.$task->getId()->toRfc4122().'/subscription',
            headers: $this->apiHostCsrfHeaders(),
        );
        self::assertOk($subscription);
        self::assertSame(
            'https://api.cortex.local/background-tasks/'.$task->getId()->toRfc4122(),
            $subscription->toArray()['topic'],
        );
        self::assertNotEmpty($subscription->getHeaders(false)['set-cookie'] ?? []);
    }

    private function createTask(): BackgroundTask
    {
        $task = $this->service(BackgroundTaskManager::class)->create(
            'estimate.import',
            ConfirmationMode::Required,
            $this->user,
        );
        $this->service(EntityManagerInterface::class)->flush();

        return $task;
    }

    /** @return array<string, string> */
    private function apiHostCsrfHeaders(): array
    {
        $cookie = $this->client->getCookieJar()->get(AuthCookieManager::CSRF_COOKIE, '/', 'api.cortex.local');
        if ($cookie === null) {
            throw new LogicException('CSRF-cookie для api.cortex.local отсутствует.');
        }

        return ['x-csrf-token' => $cookie->getValue()];
    }

    public function testRetryWithoutModuleFactoryReturnsConflict(): void
    {
        $task = $this->createTask();
        $task->fail('file_invalid', 'Файл повреждён.');
        $this->service(EntityManagerInterface::class)->flush();

        $response = $this->post(
            '/background-tasks/'.$task->getId()->toRfc4122().'/retry',
            headers: $this->apiHostCsrfHeaders(),
        );

        self::assertStatus($response, Response::HTTP_CONFLICT);
        self::assertSame('background_task_retry_not_supported', $response->toArray(false)['type']);
    }

    public function testUserCannotReadAnotherUsersTask(): void
    {
        $task = $this->createTask();

        $this->client->getCookieJar()->clear();
        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));

        self::assertNotFound($this->get('/background-tasks/'.$task->getId()->toRfc4122()));
    }

    public function testRetryRequiresDedicatedPermission(): void
    {
        $task = $this->createTask();
        $roleCode = 'ROLE_BACKGROUND_TASK_VIEWER_'.strtoupper(bin2hex(random_bytes(4)));
        $this->service(RoleManager::class)->create($roleCode, 'Наблюдатель задач', []);

        $this->client->getCookieJar()->clear();
        self::assertOk($this->login($this->createUser([$roleCode])));

        self::assertForbidden(
            $this->post(
                '/background-tasks/'.$task->getId()->toRfc4122().'/retry',
                headers: $this->apiHostCsrfHeaders(),
            )
        );
    }

    public function testUserCannotCreateSubscriptionForAnotherUsersTask(): void
    {
        $task = $this->createTask();

        $this->client->getCookieJar()->clear();
        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));

        self::assertNotFound(
            $this->post(
                '/background-tasks/'.$task->getId()->toRfc4122().'/subscription',
                headers: $this->apiHostCsrfHeaders(),
            )
        );
    }

    public function testCollectionContainsOnlyTasksRequestedByCurrentUser(): void
    {
        $otherUser = $this->createUser(['ROLE_OBSERVER']);
        $otherTask = $this->service(BackgroundTaskManager::class)->create(
            'warehouse.import',
            ConfirmationMode::NotRequired,
            $otherUser,
        );
        $this->service(EntityManagerInterface::class)->flush();

        $this->client->getCookieJar()->clear();
        self::assertOk($this->login($otherUser));

        $response = $this->get('/background-tasks');
        self::assertOk($response);
        self::assertSame([$otherTask->getId()->toRfc4122()], array_column($response->toArray(), 'id'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->setDefaultOptions([
            'base_uri' => 'https://api.cortex.local',
            'headers' => ['accept' => 'application/json'],
        ]);
        $this->synchronizeRbac();
        $this->user = $this->createUser();
        self::assertOk($this->login($this->user));
    }
}
