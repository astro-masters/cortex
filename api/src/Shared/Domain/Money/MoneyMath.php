<?php

declare(strict_types=1);

namespace Cortex\Shared\Domain\Money;

final class MoneyMath
{
    /**
     * Округление до копеек: половина копейки округляется от нуля.
     *
     * @param numeric-string $value
     * @return numeric-string
     */
    public static function round(string $value): string
    {
        return bcadd($value, str_starts_with($value, '-') ? '-0.005' : '0.005', 2);
    }

    /**
     * @param numeric-string $quantity
     * @param numeric-string $price
     * @return numeric-string
     */
    public static function multiply(string $quantity, string $price): string
    {
        return self::round(bcmul($quantity, $price, 3));
    }

    /**
     * @param numeric-string $left
     * @param numeric-string $right
     * @return numeric-string
     */
    public static function add(string $left, string $right): string
    {
        return self::round(bcadd($left, $right, 3));
    }
}
