<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261022165653 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создаёт таблицу ссылок для восстановления пароля.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_password_reset_link (
              id UUID NOT NULL,
              expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              user_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX idx_password_reset_user_created ON identity_password_reset_link (user_id, created_at)
        SQL);
        $this->addSql('CREATE INDEX idx_password_reset_expires ON identity_password_reset_link (expires_at)');
        $this->addSql('CREATE INDEX IDX_72CD4693A76ED395 ON identity_password_reset_link (user_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_password_reset_link
            ADD
              CONSTRAINT FK_72CD4693A76ED395 FOREIGN KEY (user_id) REFERENCES identity_user (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE identity_password_reset_link DROP CONSTRAINT FK_72CD4693A76ED395');
        $this->addSql('DROP TABLE identity_password_reset_link');
    }
}
