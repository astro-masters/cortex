<?php

declare(strict_types=1);

namespace Cortex\Tests\Traits;

use Faker\Factory as FakerFactory;
use Faker\Generator as FakerGenerator;

/**
 * Добавляет Faker только тем тестам, которым он действительно нужен.
 */
trait HasFaker
{
    private ?FakerGenerator $fakerGenerator = null;

    protected function setUpFaker(): void
    {
        $this->fakerGenerator = FakerFactory::create($this->fakerLocale());
    }

    private function fakerLocale(): string
    {
        $locale = static::getContainer()->getParameter('kernel.default_locale');

        if (!is_string($locale)) {
            throw new \LogicException('Параметр kernel.default_locale должен быть строкой.');
        }

        return $this->resolveFakerLocale($locale);
    }

    private function resolveFakerLocale(string $locale): string
    {
        return match ($locale) {
            'ru' => 'ru_RU',
            'en' => 'en_US',
            default => $locale,
        };
    }

    protected function faker(): FakerGenerator
    {
        return $this->fakerGenerator ??= FakerFactory::create(
            $this->fakerLocale(),
        );
    }
}
