<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use InvalidArgumentException;

final class ProductNameNormalizer
{
    public function normalize(string $title): string
    {
        $title = trim($title);
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $title);
        if ($normalized === null) {
            throw new InvalidArgumentException('Название товара содержит некорректный UTF-8.');
        }

        return mb_strtolower(trim($normalized), 'UTF-8');
    }

    public function identityKey(string $normalizedTitle): string
    {
        return hash('sha256', $normalizedTitle);
    }
}
