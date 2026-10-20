<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Identity;

use Cortex\Module\Identity\Application\Service\RoleManager;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Symfony\Component\Uid\Uuid;

final class RolePermissionApiTest extends IdentityApiTestCase
{
    public function testPermissionsCanBeRead(): void
    {
        $collection = $this->get('/permissions?filter%5Bcode%5D=user.view');
        self::assertOk($collection);
        self::assertContains('user.view', array_column($collection->toArray()['collection'], 'code'));

        $item = $this->get('/permissions/user.view');
        self::assertOk($item);
        self::assertSame('identity', $item->toArray()['module']);
    }

    public function testRoleCrud(): void
    {
        $roleCode = 'ROLE_TEST_MANAGER_'.strtoupper(bin2hex(random_bytes(4)));
        $created = $this->post('/roles', [
            'code' => $roleCode,
            'name' => 'Тестовый менеджер',
            'permissions' => ['user.view', 'role.view'],
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $role = $created->toArray();
        self::assertSame($roleCode, $role['code']);
        self::assertEqualsCanonicalizing(['user.view', 'role.view'], $role['permissions']);

        $id = $role['id'];
        self::assertTrue(is_string($id) && Uuid::isValid($id));

        $item = $this->get('/roles/'.$id);
        self::assertOk($item);
        self::assertSame('Тестовый менеджер', $item->toArray()['name']);

        $collection = $this->get('/roles?filter%5Bcode%5D='.rawurlencode($roleCode));
        self::assertOk($collection);
        self::assertContains($roleCode, array_column($collection->toArray()['collection'], 'code'));

        $updated = $this->patch('/roles/'.$id, [
            'name' => 'Обновлённый менеджер',
            'permissions' => ['user.view'],
        ], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame('Обновлённый менеджер', $updated->toArray()['name']);
        self::assertSame(['user.view'], $updated->toArray()['permissions']);

        self::assertNoContent($this->delete('/roles/'.$id, $this->csrfHeaders()));
        self::assertNull($this->service(RoleRepository::class)->find($id));
    }

    public function testMutationRequiresCsrfToken(): void
    {
        $response = $this->post('/roles', [
            'code' => 'ROLE_WITHOUT_CSRF',
            'name' => 'Роль без CSRF',
            'permissions' => [],
        ]);

        self::assertForbidden($response);
        self::assertSame('invalid_csrf_token', $response->toArray(false)['type']);
    }

    public function testPermissionVoterRejectsForbiddenOperation(): void
    {
        $roleCode = 'ROLE_TEST_VIEWER_'.strtoupper(bin2hex(random_bytes(4)));
        $viewerRole = $this->service(RoleManager::class)->create(
            $roleCode,
            'Тестовый наблюдатель',
            ['role.view'],
        );
        self::assertSame($roleCode, $viewerRole->getCode());

        $this->client->getCookieJar()->clear();
        self::assertOk($this->login($this->createUser([$roleCode])));

        self::assertOk($this->get('/roles'));
        $response = $this->post('/roles', [
            'code' => 'ROLE_FORBIDDEN',
            'name' => 'Недоступная роль',
            'permissions' => [],
        ], $this->csrfHeaders());
        self::assertForbidden($response);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
    }
}
