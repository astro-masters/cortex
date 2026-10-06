<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261004221253 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет пользователей, роли, разрешения и сессии обновления JWT.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_permission (
              id UUID NOT NULL,
              code VARCHAR(100) NOT NULL,
              name VARCHAR(150) NOT NULL,
              module VARCHAR(50) NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_98ACA09977153098 ON identity_permission (code)');
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_refresh_session (
              id UUID NOT NULL,
              token_hash VARCHAR(64) NOT NULL,
              expires_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              revoked_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              replaced_by_id UUID DEFAULT NULL,
              user_agent VARCHAR(512) DEFAULT NULL,
              ip_address VARCHAR(45) DEFAULT NULL,
              last_used_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              user_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F9144C22B3BC57DA ON identity_refresh_session (token_hash)');
        $this->addSql('CREATE INDEX idx_refresh_session_user ON identity_refresh_session (user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_role (
              id UUID NOT NULL,
              code VARCHAR(100) NOT NULL,
              name VARCHAR(150) NOT NULL,
              system BOOLEAN NOT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D96443EE77153098 ON identity_role (code)');
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_role_permission (
              role_id UUID NOT NULL,
              permission_id UUID NOT NULL,
              PRIMARY KEY (role_id, permission_id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_9B11EB4FD60322AC ON identity_role_permission (role_id)');
        $this->addSql('CREATE INDEX IDX_9B11EB4FFED90CCA ON identity_role_permission (permission_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_user (
              id UUID NOT NULL,
              email VARCHAR(254) NOT NULL,
              phone VARCHAR(16) NOT NULL,
              password VARCHAR(255) NOT NULL,
              fio VARCHAR(255) NOT NULL,
              work_position VARCHAR(255) NOT NULL,
              status VARCHAR(255) NOT NULL,
              auth_version INT NOT NULL,
              last_login_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_identity_user_email ON identity_user (email)');
        $this->addSql('CREATE UNIQUE INDEX uniq_identity_user_phone ON identity_user (phone)');
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_user_role (
              user_id UUID NOT NULL,
              role_id UUID NOT NULL,
              PRIMARY KEY (user_id, role_id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_CF1357EBA76ED395 ON identity_user_role (user_id)');
        $this->addSql('CREATE INDEX IDX_CF1357EBD60322AC ON identity_user_role (role_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_refresh_session
            ADD
              CONSTRAINT FK_F9144C22A76ED395 FOREIGN KEY (user_id) REFERENCES identity_user (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_role_permission
            ADD
              CONSTRAINT FK_9B11EB4FD60322AC FOREIGN KEY (role_id) REFERENCES identity_role (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_role_permission
            ADD
              CONSTRAINT FK_9B11EB4FFED90CCA FOREIGN KEY (permission_id) REFERENCES identity_permission (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_user_role
            ADD
              CONSTRAINT FK_CF1357EBA76ED395 FOREIGN KEY (user_id) REFERENCES identity_user (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              identity_user_role
            ADD
              CONSTRAINT FK_CF1357EBD60322AC FOREIGN KEY (role_id) REFERENCES identity_role (id) ON DELETE CASCADE
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE identity_refresh_session DROP CONSTRAINT FK_F9144C22A76ED395');
        $this->addSql('ALTER TABLE identity_role_permission DROP CONSTRAINT FK_9B11EB4FD60322AC');
        $this->addSql('ALTER TABLE identity_role_permission DROP CONSTRAINT FK_9B11EB4FFED90CCA');
        $this->addSql('ALTER TABLE identity_user_role DROP CONSTRAINT FK_CF1357EBA76ED395');
        $this->addSql('ALTER TABLE identity_user_role DROP CONSTRAINT FK_CF1357EBD60322AC');
        $this->addSql('DROP TABLE identity_permission');
        $this->addSql('DROP TABLE identity_refresh_session');
        $this->addSql('DROP TABLE identity_role');
        $this->addSql('DROP TABLE identity_role_permission');
        $this->addSql('DROP TABLE identity_user');
        $this->addSql('DROP TABLE identity_user_role');
    }
}
