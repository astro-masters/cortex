<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature\Catalog;

use Cortex\Module\Catalog\Application\Service\ProductNameNormalizer;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductNameNormalizerTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function names(): iterable
    {
        yield 'Russian case' => ["  КАБЕЛЬ\tВВГ  ", 'кабель ввг'];
        yield 'Unicode spaces' => ["Кабель\u{00A0}\u{2003}ВВГ", 'кабель ввг'];
        yield 'Punctuation and dimensions remain significant' => ['Кабель ВВГ 3×2,5 мм', 'кабель ввг 3×2,5 мм'];
        yield 'Yo remains distinct' => ['Ёрш', 'ёрш'];
    }

    #[DataProvider('names')]
    public function testNormalizesUnicodeCaseAndWhitespace(string $name, string $expected): void
    {
        self::assertSame($expected, (new ProductNameNormalizer())->normalize($name));
    }

    public function testIdentityHashDependsOnlyOnNormalizedTitle(): void
    {
        $normalizer = new ProductNameNormalizer();
        self::assertSame($normalizer->identityKey('кабель ввг'), $normalizer->identityKey('кабель ввг'));
        self::assertNotSame($normalizer->identityKey('ёрш'), $normalizer->identityKey('ерш'));
        self::assertSame(64, strlen($normalizer->identityKey('кабель ввг')));
    }

    public function testCatalogIdEnforcesPositivePostgresBigintRange(): void
    {
        self::assertTrue(CatalogId::isValid('1'));
        self::assertTrue(CatalogId::isValid('9223372036854775807'));
        self::assertFalse(CatalogId::isValid('0'));
        self::assertFalse(CatalogId::isValid('9223372036854775808'));
    }
}
