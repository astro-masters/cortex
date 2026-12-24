<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\Project;

use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;
use Cortex\Module\Project\Domain\Entity\CustomerRequisiteType;
use Cortex\Tests\Api\Identity\IdentityApiTestCase;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;

final class CustomerApiTest extends IdentityApiTestCase
{
    public function testCustomerCollectionIsPaginated(): void
    {
        $first = $this->post('/customers', ['title' => 'Альфа'], $this->csrfHeaders())->toArray();
        $second = $this->post('/customers', ['title' => 'Бета'], $this->csrfHeaders())->toArray();

        $pageOne = $this->get('/customers?page=1&itemsPerPage=1');
        $pageTwo = $this->get('/customers?page=2&itemsPerPage=1');

        self::assertOk($pageOne);
        self::assertOk($pageTwo);
        self::assertSame([$first['id']], array_column($pageOne->toArray(), 'id'));
        self::assertSame([$second['id']], array_column($pageTwo->toArray(), 'id'));
    }

    public function testCustomerCollectionClampsPageSizeToOneAndOneHundred(): void
    {
        for ($index = 0; $index < 101; ++$index) {
            $this->post('/customers', ['title' => sprintf('Граница %03d', $index)], $this->csrfHeaders());
        }

        $minimum = $this->get('/customers?page=0&itemsPerPage=0');
        $maximum = $this->get('/customers?page=1&itemsPerPage=101');

        self::assertOk($minimum);
        self::assertOk($maximum);
        self::assertCount(1, $minimum->toArray());
        self::assertCount(100, $maximum->toArray());
    }

    public function testProfileUpdatesSharedCustomerAndExistingRequisitesAtomically(): void
    {
        $customer = $this->post('/customers', ['title' => 'Общий заказчик'], $this->csrfHeaders())->toArray();
        $id = $customer['id'];
        $profile = $this->put('/customers/'.$id.'/profile', [
            'title' => 'Обновлённый заказчик', 'inn' => '7701234567', 'ogrn' => '1027700123456',
            'kpp' => '770101001', 'legalAddress' => 'Москва', 'contactName' => 'Иван Петров',
            'phone' => '+79990000000', 'email' => 'ivan@example.com',
        ], $this->csrfHeaders());
        self::assertOk($profile);
        self::assertSame('7701234567', $profile->toArray()['inn']);
        self::assertSame('Иван Петров', $this->get('/customers/'.$id.'/profile')->toArray()['contactName']);
        self::assertCount(2, $this->get('/customers/'.$id.'/requisites')->toArray());

        $invalid = $this->put('/customers/'.$id.'/profile', ['title' => 'Не сохранять', 'email' => 'не почта'], $this->csrfHeaders());
        self::assertUnprocessable($invalid);
        self::assertSame('Обновлённый заказчик', $this->get('/customers/'.$id.'/profile')->toArray()['title']);
    }

    public function testCustomerAndRequisiteLifecycle(): void
    {
        $created = $this->post('/customers', ['title' => 'ООО Тест'], $this->csrfHeaders());
        self::assertCreated($created);
        $customer = $created->toArray();
        self::assertNotEmpty($customer['userCreatedId']);
        $id = $customer['id'];

        $inn = $this->post('/customers/'.$id.'/requisites', ['type' => 'inn', 'value' => '0012345678'], $this->csrfHeaders());
        self::assertCreated($inn);
        self::assertSame('0012345678', $inn->toArray()['value']);
        $bik = $this->post('/customers/'.$id.'/requisites', ['type' => 'bik', 'value' => '044525000'], $this->csrfHeaders());
        self::assertCreated($bik);
        self::assertCount(2, $this->get('/customers/'.$id.'/requisites')->toArray());

        $duplicate = $this->post('/customers/'.$id.'/requisites', ['type' => 'inn', 'value' => '9999999999'], $this->csrfHeaders());
        self::assertSame(409, $duplicate->getStatusCode());
        self::assertSame('customer_requisite_type_exists', $duplicate->toArray(false)['type']);

        $updatedRequisite = $this->put('/customers/'.$id.'/requisites/'.$inn->toArray()['id'], ['value' => '0098765432'], $this->csrfHeaders());
        self::assertOk($updatedRequisite);
        self::assertSame('inn', $updatedRequisite->toArray()['type']);
        self::assertSame('0098765432', $updatedRequisite->toArray()['value']);
        self::assertNoContent($this->delete('/customers/'.$id.'/requisites/'.$bik->toArray()['id'], $this->csrfHeaders()));
        self::assertCount(1, $this->get('/customers/'.$id.'/requisites')->toArray());

        $updatedCustomer = $this->put('/customers/'.$id, ['title' => 'ООО Обновлённое'], $this->csrfHeaders());
        self::assertOk($updatedCustomer);
        self::assertSame('ООО Обновлённое', $updatedCustomer->toArray()['title']);
        self::assertNoContent($this->delete('/customers/'.$id, $this->csrfHeaders()));
        self::assertInstanceOf(CustomerRequisite::class, $this->repo(CustomerRequisite::class)->find($inn->toArray()['id']));
        self::assertNotFound($this->get('/customers/'.$id));
        self::assertNotFound($this->get('/customers/'.$id.'/requisites'));
    }

    public function testRequisiteMustBelongToCustomerInUrl(): void
    {
        $first = $this->post('/customers', ['title' => 'Первая'], $this->csrfHeaders())->toArray();
        $second = $this->post('/customers', ['title' => 'Вторая'], $this->csrfHeaders())->toArray();
        $requisite = $this->post('/customers/'.$first['id'].'/requisites', ['type' => 'bank', 'value' => 'Банк'], $this->csrfHeaders())->toArray();

        $response = $this->put('/customers/'.$second['id'].'/requisites/'.$requisite['id'], ['value' => 'Подмена'], $this->csrfHeaders());
        self::assertNotFound($response);
    }

    public function testRequisiteTypeCanExistOnDifferentCustomers(): void
    {
        $first = $this->post('/customers', ['title' => 'Компания один'], $this->csrfHeaders())->toArray();
        $second = $this->post('/customers', ['title' => 'Компания два'], $this->csrfHeaders())->toArray();
        self::assertCreated($this->post('/customers/'.$first['id'].'/requisites', ['type' => 'inn', 'value' => '0000000001'], $this->csrfHeaders()));
        self::assertCreated($this->post('/customers/'.$second['id'].'/requisites', ['type' => 'inn', 'value' => '0000000002'], $this->csrfHeaders()));
    }

    public function testPhysicalCustomerDeleteCascadesRequisites(): void
    {
        $actor = $this->createUser();
        $customer = new Customer('Физическое удаление', $actor);
        $requisite = new CustomerRequisite($customer, CustomerRequisiteType::Inn, '0000000000');
        $this->em()->persist($customer);
        $this->em()->persist($requisite);
        $this->em()->flush();
        $id = $customer->getId();
        $requisiteId = $requisite->getId();
        $this->em()->remove($customer);
        $this->em()->flush();
        $this->em()->clear();
        self::assertNull($this->repo(Customer::class)->find($id));
        self::assertNull($this->repo(CustomerRequisite::class)->find($requisiteId));
    }

    public function testPhysicalCustomerDeleteIsRestrictedByContract(): void
    {
        $actor = $this->createUser();
        $customer = new Customer('Связанный заказчик', $actor);
        $contract = new Contract('ФК-001', 'Москва', null, null, $actor, $actor, $customer);
        $this->em()->persist($customer);
        $this->em()->persist($contract);
        $this->em()->flush();

        try {
            $this->em()->getConnection()->executeStatement('DELETE FROM project_customer WHERE id = ?', [$customer->getId()]);
            self::fail('Внешний ключ должен запрещать удаление заказчика с договором.');
        } catch (ForeignKeyConstraintViolationException) {
            self::assertTrue(true);
        }
    }

    public function testObserverCannotReadCustomers(): void
    {
        self::assertOk($this->login($this->createUser(['ROLE_OBSERVER'])));
        self::assertForbidden($this->get('/customers'));
        self::assertForbidden($this->post('/customers', ['title' => 'Запрещено'], $this->csrfHeaders()));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
    }
}
