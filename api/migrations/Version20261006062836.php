<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261006062836 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет фоновые задачи, историю попыток и transactional outbox.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE background_task (
              id UUID NOT NULL,
              type VARCHAR(100) NOT NULL,
              state VARCHAR(255) NOT NULL,
              confirmation_mode VARCHAR(255) NOT NULL,
              resource_type VARCHAR(100) DEFAULT NULL,
              resource_id UUID DEFAULT NULL,
              result_type VARCHAR(100) DEFAULT NULL,
              result_id UUID DEFAULT NULL,
              stage VARCHAR(100) NOT NULL,
              progress_current INT NOT NULL,
              progress_total INT DEFAULT NULL,
              progress_unit VARCHAR(50) DEFAULT NULL,
              message_code VARCHAR(150) DEFAULT NULL,
              message_parameters JSON NOT NULL,
              error_code VARCHAR(100) DEFAULT NULL,
              error_message VARCHAR(1000) DEFAULT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              heartbeat_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              version INT DEFAULT 1 NOT NULL,
              requested_by_id UUID DEFAULT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX idx_background_task_requester ON background_task (requested_by_id)');
        $this->addSql('CREATE INDEX idx_background_task_state_created ON background_task (state, created_at)');
        $this->addSql(<<<'SQL'
            CREATE TABLE background_task_attempt (
              id UUID NOT NULL,
              number INT NOT NULL,
              message_id UUID NOT NULL,
              state VARCHAR(255) NOT NULL,
              error_code VARCHAR(100) DEFAULT NULL,
              error_message VARCHAR(1000) DEFAULT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              task_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_background_task_attempt_number ON background_task_attempt (task_id, number)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_background_task_attempt_message ON background_task_attempt (message_id)
        SQL);
        $this->addSql('CREATE INDEX IDX_5DE903058DB60186 ON background_task_attempt (task_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE background_task_outbox (
              id UUID NOT NULL,
              message_class VARCHAR(255) NOT NULL,
              payload TEXT NOT NULL,
              delivery_attempts INT NOT NULL,
              last_error VARCHAR(1000) DEFAULT NULL,
              available_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              published_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX idx_background_task_outbox_pending ON background_task_outbox (
              published_at, available_at, created_at
            )
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              background_task
            ADD
              CONSTRAINT FK_ABECC6144DA1E751 FOREIGN KEY (requested_by_id) REFERENCES identity_user (id) ON DELETE
            SET
              NULL NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              background_task_attempt
            ADD
              CONSTRAINT FK_5DE903058DB60186 FOREIGN KEY (task_id) REFERENCES background_task (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE background_task DROP CONSTRAINT FK_ABECC6144DA1E751');
        $this->addSql('ALTER TABLE background_task_attempt DROP CONSTRAINT FK_5DE903058DB60186');
        $this->addSql('DROP TABLE background_task');
        $this->addSql('DROP TABLE background_task_attempt');
        $this->addSql('DROP TABLE background_task_outbox');
    }
}
