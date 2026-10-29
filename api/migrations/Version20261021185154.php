<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Exception\IrreversibleMigration;

/**
 * Legacy marker for a migration already recorded in deployed databases.
 * Its schema is represented by the DynamicForm package migration and the
 * following Version20261021191641 migration in this repository.
 */
final class Version20261021185154 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Регистрирует ранее применённую legacy-миграцию DynamicForm';
    }

    public function up(Schema $schema): void
    {
        // Структура DynamicForm создаётся миграцией пакета, индексы нормализует следующая миграция.
    }

    public function down(Schema $schema): void
    {
        throw new IrreversibleMigration('Legacy-миграция зарегистрирована без исходного SQL; откатить её автоматически нельзя.');
    }
}
