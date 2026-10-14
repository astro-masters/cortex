<?php

declare(strict_types=1);

namespace Cortex\Tests\Api\DynamicForm;

use Cortex\Tests\Api\Identity\IdentityApiTestCase;

final class DynamicFormApiTest extends IdentityApiTestCase
{
    public function testContractAndCustomerDefinitionsAreDeliveredByTheApi(): void
    {
        $contractForm = $this->get('/forms/project.contracts');
        self::assertOk($contractForm);
        $contractDefinition = $contractForm->toArray();
        self::assertSame('project.contracts', $contractDefinition['code']);
        self::assertSame('POST', $contractDefinition['submit']['method']);
        self::assertContains('description', array_column($contractDefinition['definition']['ui']['fields'], 'name'));

        $customerForm = $this->get('/forms/project.customers');
        self::assertOk($customerForm);
        self::assertSame('project.customers', $customerForm->toArray()['code']);

        $requisitesForm = $this->get('/forms/project.customer_requisites');
        self::assertOk($requisitesForm);
        self::assertArrayNotHasKey('submit', $requisitesForm->toArray());
    }

    public function testContractEditDefinitionUsesPutAndCurrentValues(): void
    {
        $customer = $this->post('/customers', ['title' => 'Форма тестов'], $this->csrfHeaders());
        self::assertCreated($customer);
        $contract = $this->post('/contracts', [
            'number' => 'Ф-001',
            'address' => 'Москва',
            'customerId' => $customer->toArray()['id'],
            'description' => 'Действующее описание',
        ], $this->csrfHeaders());
        self::assertCreated($contract);

        $form = $this->get('/forms/project.contracts/'.$contract->toArray()['id']);
        self::assertOk($form);
        $response = $form->toArray();
        self::assertSame('PUT', $response['submit']['method']);
        self::assertSame('Действующее описание', $response['data']['description']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->synchronizeRbac();
        self::assertOk($this->login($this->createUser()));
    }
}
