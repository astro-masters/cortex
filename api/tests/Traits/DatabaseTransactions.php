<?php

declare(strict_types=1);

namespace Cortex\Tests\Traits;

use Doctrine\DBAL\Connection;
use LogicException;

/**
 * Оборачивает тест в транзакцию основного Doctrine EntityManager.
 *
 * Изменения, сделанные другим соединением или асинхронным обработчиком,
 * эта транзакция откатить не сможет. Магии пока не завезли, даже в Doctrine.
 */
trait DatabaseTransactions
{
    private ?int $databaseTransactionInitialLevel = null;

    protected function setUpDatabaseTransactions(): void
    {
        $connection = $this->databaseConnection();
        $this->databaseTransactionInitialLevel = $connection->getTransactionNestingLevel();
        $connection->beginTransaction();
    }

    private function databaseConnection(): Connection
    {
        return $this->em()->getConnection();
    }

    protected function tearDownDatabaseTransactions(): void
    {
        if (null === $this->databaseTransactionInitialLevel) {
            return;
        }

        $entityManager = $this->em();
        $connection = $entityManager->getConnection();
        $initialLevel = $this->databaseTransactionInitialLevel;
        $this->databaseTransactionInitialLevel = null;

        try {
            $currentLevel = $connection->getTransactionNestingLevel();

            if ($currentLevel <= $initialLevel) {
                throw new LogicException(
                    'Тест завершил управляющую транзакцию. Данные уже нельзя гарантированно откатить.',
                );
            }

            while ($connection->getTransactionNestingLevel() > $initialLevel) {
                $connection->rollBack();
            }
        } finally {
            $entityManager->clear();
        }
    }
}
