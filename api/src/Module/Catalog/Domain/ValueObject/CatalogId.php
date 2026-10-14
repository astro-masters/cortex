<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Domain\ValueObject;

final class CatalogId
{
    private const string MAXIMUM = '9223372036854775807';

    public static function normalizeUriVariable(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = (string)$value;

        return self::isValid($id) ? $id : null;
    }

    public static function isValid(string $value): bool
    {
        if (preg_match('/^[1-9][0-9]{0,18}$/', $value) !== 1 || !is_numeric($value)) {
            return false;
        }

        return bccomp($value, self::MAXIMUM, 0) <= 0;
    }
}
