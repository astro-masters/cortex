<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261012154000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создаёт таблицу общих и пользовательских настроек динамических форм';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE dynamic_form_settings (id UUID NOT NULL, name VARCHAR(150) NOT NULL, code VARCHAR(150) NOT NULL, visible_fields JSON NOT NULL, sort_fields JSON NOT NULL, user_identity UUID DEFAULT NULL, options JSON NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_dynamic_form_settings_global ON dynamic_form_settings (code) WHERE user_identity IS NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_dynamic_form_settings_user ON dynamic_form_settings (code, user_identity) WHERE user_identity IS NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE dynamic_form_settings');
    }
}
