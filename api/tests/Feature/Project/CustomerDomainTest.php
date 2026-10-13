<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Project;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Customer;
use Cortex\Module\Project\Domain\Entity\CustomerRequisite;
use Cortex\Module\Project\Domain\Entity\CustomerRequisiteType;
use DomainException;
use PHPUnit\Framework\TestCase;

final class CustomerDomainTest extends TestCase
{
    public function testAuditUpdateAndSoftDelete(): void
    {
        $actor = $this->user();
        $customer = new Customer('ООО Тест', $actor);
        self::assertSame($actor, $customer->getUserCreated());
        self::assertSame($customer->getCreatedAt(), $customer->getUpdatedAt());
        $customer->update('ООО Новое', $actor);
        self::assertSame('ООО Новое', $customer->getTitle());
        $customer->delete($actor);
        self::assertNotNull($customer->getDeletedAt());
        self::assertSame($customer->getDeletedAt(), $customer->getUpdatedAt());
    }

    private function user(): User
    {
        return new User('customer@example.com', '+79000000000', 'hash', 'Тестовый пользователь', 'Специалист');
    }

    public function testRequisitesKeepStringValuesAndRejectEmptyValues(): void
    {
        $customer = new Customer('ООО Тест', $this->user());
        $requisite = new CustomerRequisite($customer, CustomerRequisiteType::Inn, '  0012345678  ');
        self::assertSame('0012345678', $requisite->getValue());
        $requisite->updateValue('0098765432');
        self::assertSame('0098765432', $requisite->getValue());
        $this->expectException(DomainException::class);
        $requisite->updateValue('  ');
    }
}
