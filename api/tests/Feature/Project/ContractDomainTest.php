<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Project;

use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Domain\Entity\Contract;
use PHPUnit\Framework\TestCase;

final class ContractDomainTest extends TestCase
{
    public function testAuditAndSoftDelete(): void
    {
        $actor = $this->user('actor@example.com');
        $responsible = $this->user('responsible@example.com');
        $contract = new Contract('Д-001', 'Москва', '55.750000', '37.620000', $responsible, $actor);

        self::assertSame($actor, $contract->getUserCreated());
        self::assertSame($actor, $contract->getUserUpdated());
        self::assertSame($contract->getCreatedAt(), $contract->getUpdatedAt());

        $contract->update('Д-002', 'Санкт-Петербург', null, null, $responsible, $actor);
        self::assertSame('Д-002', $contract->getNumber());
        self::assertNull($contract->getLatitude());

        $contract->delete($actor);
        self::assertNotNull($contract->getDeletedAt());
        self::assertSame($actor, $contract->getUserUpdated());
    }

    public function testEstimateCannotMoveToAnotherContract(): void
    {
        $actor = $this->user('actor@example.com');
        $first = new Contract('Д-001', 'Москва', null, null, $actor, $actor);
        $second = new Contract('Д-002', 'Москва', null, null, $actor, $actor);
        $estimate = new Estimate('Смета');
        $estimate->assignTo($first);

        $this->expectException(\DomainException::class);
        $estimate->assignTo($second);
    }

    private function user(string $email): User
    {
        return new User($email, '+79000000000', 'hash', 'Тестовый пользователь', 'Специалист');
    }
}
