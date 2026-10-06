<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature;

use Cortex\Tests\Traits\DatabaseTransactions;
use Cortex\Tests\Traits\HasFaker;

final class FeatureTestCaseTest extends FeatureTestCase
{
    use DatabaseTransactions;
    use HasFaker;

    public function testProvidesEntityManagerInsideTransaction(): void
    {
        self::assertTrue($this->em()->isOpen());
        self::assertTrue($this->em()->getConnection()->isTransactionActive());
        self::assertNotSame('', $this->faker()->word());
    }
}
