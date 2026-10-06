<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Identity;

use Cortex\Module\Identity\Application\Service\PhoneNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNormalizerTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function validPhones(): iterable
    {
        yield 'российский номер без кода страны' => ['9991234567', '+79991234567'];
        yield 'российский номер через восьмёрку' => ['8 (999) 123-45-67', '+79991234567'];
        yield 'международный формат' => ['+49 30 12345678', '+493012345678'];
    }

    #[DataProvider('validPhones')]
    public function testNormalizesPhone(string $input, string $expected): void
    {
        self::assertSame($expected, new PhoneNormalizer()->normalize($input));
    }

    public function testRejectsInvalidPhone(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Телефон должен быть указан в международном формате.');

        new PhoneNormalizer()->normalize('123');
    }
}
