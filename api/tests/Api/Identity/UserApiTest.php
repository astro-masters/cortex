<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Identity;

use Cortex\Module\Identity\Application\Service\RoleManager;
use Symfony\Component\Uid\Uuid;

final class UserApiTest extends IdentityApiTestCase
{
    public function testUserCrudAndStatusLifecycle(): void
    {
        $suffix = bin2hex(random_bytes(5));
        $roleCode = 'ROLE_TEST_OPERATOR_'.strtoupper($suffix);
        $this->service(RoleManager::class)->create($roleCode, 'Тестовый оператор', ['user.view']);
        $created = $this->post('/users', [
            'email' => "operator-{$suffix}@example.com",
            'phone' => '+79'.random_int(10_000_000, 99_999_999),
            'password' => self::PASSWORD,
            'fio' => 'Иванов Иван Иванович',
            'workPosition' => 'Оператор',
            'roles' => [$roleCode],
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $user = $created->toArray();
        self::assertSame('active', $user['status']);
        self::assertSame([$roleCode], $user['roles']);

        $id = $user['id'];
        self::assertTrue(is_string($id) && Uuid::isValid($id));

        $item = $this->get('/users/'.$id);
        self::assertOk($item);
        self::assertSame('Иванов Иван Иванович', $item->toArray()['fio']);

        $collection = $this->get('/users?query='.urlencode($user['email']));
        self::assertOk($collection);
        self::assertSame($id, $collection->toArray()['collection'][0]['id']);
        self::assertSame(['page' => 1, 'perPage' => 32, 'total' => 1, 'cntPages' => 1], $collection->toArray()['meta']);

        $secondPage = $this->get('/users?query='.urlencode($user['email']).'&page=2&itemsPerPage=1');
        self::assertOk($secondPage);
        self::assertSame([], $secondPage->toArray()['collection']);
        self::assertSame(['page' => 2, 'perPage' => 1, 'total' => 1, 'cntPages' => 1], $secondPage->toArray()['meta']);

        $updated = $this->patch('/users/'.$id, [
            'fio' => 'Петров Пётр Петрович',
            'workPosition' => 'Старший оператор',
        ], $this->csrfHeaders());
        self::assertOk($updated);
        self::assertSame('Петров Пётр Петрович', $updated->toArray()['fio']);
        self::assertSame('Старший оператор', $updated->toArray()['workPosition']);

        $roles = $this->put('/users/'.$id.'/roles', [
            'roles' => ['ROLE_OBSERVER'],
        ], $this->csrfHeaders());
        self::assertOk($roles);
        self::assertSame(['ROLE_OBSERVER'], $roles->toArray()['roles']);

        $blocked = $this->post('/users/'.$id.'/block', headers: $this->csrfHeaders());
        self::assertOk($blocked);
        self::assertSame('blocked', $blocked->toArray()['status']);

        $unblocked = $this->post('/users/'.$id.'/unblock', headers: $this->csrfHeaders());
        self::assertOk($unblocked);
        self::assertSame('active', $unblocked->toArray()['status']);
    }

    public function testUserPasswordCanBeGeneratedButExplicitInvalidPasswordsAreRejected(): void
    {
        $suffix = bin2hex(random_bytes(5));
        $roleCode = 'ROLE_TEST_GENERATED_'.strtoupper($suffix);
        $this->service(RoleManager::class)->create($roleCode, 'Тестовый исполнитель', ['user.view']);
        $payload = [
            'email' => "generated-{$suffix}@example.com",
            'phone' => '+79'.random_int(10_000_000, 99_999_999),
            'fio' => 'Сидоров Сидор Сидорович',
            'workPosition' => 'Исполнитель',
            'roles' => [$roleCode],
        ];

        $created = $this->post('/users', $payload, $this->csrfHeaders());
        self::assertCreated($created);
        self::assertArrayNotHasKey('password', $created->toArray());

        foreach (['', 'short'] as $password) {
            $rejected = $this->post('/users', array_replace($payload, [
                'email' => "invalid-{$suffix}-".strlen($password).'@example.com',
                'password' => $password,
            ]), $this->csrfHeaders());
            self::assertUnprocessable($rejected);
        }
    }

    public function testDeletedUsersCanBeListedRestoredAndBooleanFilterIsStrict(): void
    {
        $suffix = bin2hex(random_bytes(5));
        $email = "restore-{$suffix}@example.com";
        $created = $this->post('/users', [
            'email' => $email,
            'phone' => '+79'.random_int(10_000_000, 99_999_999),
            'password' => self::PASSWORD,
            'fio' => 'Удалённый пользователь',
            'workPosition' => 'Оператор',
            'roles' => ['ROLE_OBSERVER'],
        ], $this->csrfHeaders());
        self::assertCreated($created);
        $id = $created->toArray()['id'];

        self::assertNoContent($this->delete('/users/'.$id, $this->csrfHeaders()));
        $deletedUsers = $this->get('/users?deletable=true&query='.urlencode($email));
        self::assertOk($deletedUsers);
        self::assertSame($id, $deletedUsers->toArray()['collection'][0]['id']);
        self::assertNotNull($deletedUsers->toArray()['collection'][0]['deletedAt']);
        self::assertStatus($this->get('/users?deletable=1'), 400);

        $restored = $this->post('/users/'.$id.'/restore', headers: $this->csrfHeaders());
        self::assertOk($restored);
        self::assertNull($restored->toArray()['deletedAt']);
        self::assertSame('active', $restored->toArray()['status']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
    }
}
