<?php

declare(strict_types=1);

namespace Cortex\Tests\Feature;

use Cortex\Kernel;
use Cortex\Tests\Traits\HasAppTestCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Базовый класс для интеграционных тестов с контейнером и основной БД.
 * Для автоматического отката подключите DatabaseTransactions в тестовом классе.
 */
abstract class FeatureTestCase extends KernelTestCase
{
    use HasAppTestCase;

    protected function setUp(): void
    {
        parent::setUp();

        static::bootKernel();
        $this->setUpApplication();
        $this->execUpDatabaseTransactions();
    }

    private function execUpDatabaseTransactions(): void
    {
        if (method_exists($this, 'setUpDatabaseTransactions')) {
            $this->setUpDatabaseTransactions();
        }
    }

    private function execDownDatabaseTransactions(): void
    {
        if (method_exists($this, 'tearDownDatabaseTransactions')) {
            $this->tearDownDatabaseTransactions();
        }
    }

    protected function tearDown(): void
    {
        try {
            $this->execDownDatabaseTransactions();
        } finally {
            try {
                $this->tearDownApplication();
            } finally {
                parent::tearDown();
            }
        }
    }

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }
}
