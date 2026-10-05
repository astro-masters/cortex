<?php

declare(strict_types=1);

namespace Cortex\Infrastructure\Doctrine\Types;

use Carbon\CarbonImmutable;
use Carbon\Doctrine\CarbonImmutableType as BaseCarbonImmutableType;
use DateTimeInterface;
use Doctrine\DBAL\Platforms\AbstractPlatform;

/**
 * Хранит даты без часового пояса в UTC и возвращает CarbonImmutable в UTC.
 */
final class CarbonImmutableType extends BaseCarbonImmutableType
{
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        $converted = parent::convertToPHPValue($value, $platform);

        return $converted?->shiftTimezone('UTC');
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof DateTimeInterface) {
            $value = CarbonImmutable::instance($value)->utc();
        }

        return parent::convertToDatabaseValue($value, $platform);
    }
}
