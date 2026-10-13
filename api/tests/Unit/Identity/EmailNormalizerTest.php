<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Identity;

use Cortex\Module\Identity\Application\Service\EmailNormalizer;
use Egulias\EmailValidator\EmailValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EmailNormalizerTest extends TestCase
{
    private EmailNormalizer $normalizer;

    public function testNormalizesCaseAndSpaces(): void
    {
        self::assertSame('user@example.com', $this->normalizer->normalize('  User@Example.COM  '));
    }

    public function testRejectsInvalidEmail(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Указан некорректный email.');

        $this->normalizer->normalize('совсем не email');
    }

    protected function setUp(): void
    {
        $this->normalizer = new EmailNormalizer(new EmailValidator());
    }
}
