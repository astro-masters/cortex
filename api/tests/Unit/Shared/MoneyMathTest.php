<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Shared;

use Cortex\Shared\Domain\Money\MoneyMath;
use PHPUnit\Framework\TestCase;

final class MoneyMathTest extends TestCase
{
    public function testRoundsHalfAwayFromZeroToKopecks(): void
    {
        self::assertSame('690192.67', MoneyMath::multiply('1183.6', '583.13'));
        self::assertSame('470981.39', MoneyMath::multiply('1318.5', '357.21'));
        self::assertSame('1.39', MoneyMath::round('1.389'));
        self::assertSame('1.40', MoneyMath::round('1.395'));
        self::assertSame('1.38', MoneyMath::round('1.3849'));
        self::assertSame('-1.39', MoneyMath::round('-1.385'));
        self::assertSame('-1.38', MoneyMath::round('-1.3849'));
        self::assertSame('0.00', MoneyMath::multiply('0.001', '0.01'));
        self::assertSame('3.35', MoneyMath::add('1.15', '2.20'));
    }
}
