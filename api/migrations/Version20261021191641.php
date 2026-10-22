<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261021191641 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX uniq_dynamic_form_settings_user');
        $this->addSql('DROP INDEX uniq_dynamic_form_settings_global');
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_dynamic_form_settings_user ON dynamic_form_settings (code, user_identity)
            WHERE
              user_identity IS NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_dynamic_form_settings_global ON dynamic_form_settings (code)
            WHERE
              user_identity IS NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX uniq_dynamic_form_settings_global');
        $this->addSql('DROP INDEX uniq_dynamic_form_settings_user');
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_dynamic_form_settings_global ON dynamic_form_settings (code)
            WHERE
              (user_identity IS NULL)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_dynamic_form_settings_user ON dynamic_form_settings (code, user_identity)
            WHERE
              (user_identity IS NOT NULL)
        SQL);
    }
}
