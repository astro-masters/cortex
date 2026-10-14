<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Project;

use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\Customer;
use PHPUnit\Framework\TestCase;

final class ContractDomainTest extends TestCase
{
    public function testAuditAndSoftDelete(): void
    {
        $actor = $this->user('actor@example.com');
        $responsible = $this->user('responsible@example.com');
        $customer = new Customer('Заказчик', $actor);
        $contract = new Contract('Д-001', 'Москва', '55.750000', '37.620000', $responsible, $actor, $customer);

        self::assertSame($actor, $contract->getUserCreated());
        self::assertSame($actor, $contract->getUserUpdated());
        self::assertSame($contract->getCreatedAt(), $contract->getUpdatedAt());
        self::assertNull($contract->getDescription());

        $contract->update('Д-002', 'Санкт-Петербург', null, null, $responsible, $actor, $customer, 'Примечание');
        self::assertSame('Д-002', $contract->getNumber());
        self::assertNull($contract->getLatitude());
        self::assertSame('Примечание', $contract->getDescription());

        $contract->delete($actor);
        self::assertNotNull($contract->getDeletedAt());
        self::assertSame($actor, $contract->getUserUpdated());
    }

    private function user(string $email): User
    {
        return new User($email, '+79000000000', 'hash', 'Тестовый пользователь', 'Специалист');
    }

    public function testEstimateCannotMoveToAnotherContract(): void
    {
        $actor = $this->user('actor@example.com');
        $customer = new Customer('Заказчик', $actor);
        $first = new Contract('Д-001', 'Москва', null, null, $actor, $actor, $customer);
        $second = new Contract('Д-002', 'Москва', null, null, $actor, $actor, $customer);
        $estimate = new Estimate('Смета');
        $estimate->assignTo($first);

        $this->expectException(\DomainException::class);
        $estimate->assignTo($second);
    }
}
