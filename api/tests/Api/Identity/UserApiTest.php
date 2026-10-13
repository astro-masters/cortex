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
        self::assertSame($id, $collection->toArray()[0]['id']);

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

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
    }
}
