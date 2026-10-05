<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use InvalidArgumentException;

final class PhoneNormalizer
{
    public function normalize(string $phone): string
    {
        $raw = trim($phone);
        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (!$hasPlus && strlen($digits) === 10) {
            $digits = '7'.$digits;
        } elseif (!$hasPlus && strlen($digits) === 11 && str_starts_with($digits, '8')) {
            $digits = '7'.substr($digits, 1);
        }

        $normalized = '+'.$digits;
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $normalized)) {
            throw new InvalidArgumentException('Телефон должен быть указан в международном формате.');
        }

        return $normalized;
    }
}
