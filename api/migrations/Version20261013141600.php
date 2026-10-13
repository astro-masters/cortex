<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261013141600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет договоры, документацию и единственную смету с версиями для договора';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE project_contract (
              id UUID NOT NULL,
              number VARCHAR(255) NOT NULL,
              address VARCHAR(1000) NOT NULL,
              latitude NUMERIC(9, 6) DEFAULT NULL,
              longitude NUMERIC(9, 6) DEFAULT NULL,
              responsible_id UUID NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              user_created_id UUID NOT NULL,
              user_updated_id UUID NOT NULL,
              deleted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_D4C1A382602AD315 ON project_contract (responsible_id)');
        $this->addSql('CREATE INDEX IDX_D4C1A382F987D8A8 ON project_contract (user_created_id)');
        $this->addSql('CREATE INDEX IDX_D4C1A382316B011F ON project_contract (user_updated_id)');
        $this->addSql('ALTER TABLE project_contract ADD CONSTRAINT FK_CONTRACT_RESPONSIBLE FOREIGN KEY (responsible_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_contract ADD CONSTRAINT FK_CONTRACT_USER_CREATED FOREIGN KEY (user_created_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_contract ADD CONSTRAINT FK_CONTRACT_USER_UPDATED FOREIGN KEY (user_updated_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');

        $this->addSql(<<<'SQL'
            CREATE TABLE project_contract_document (
              id UUID NOT NULL,
              contract_id UUID NOT NULL,
              file_id UUID NOT NULL,
              attached_by_id UUID NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_contract_document_file ON project_contract_document (contract_id, file_id)');
        $this->addSql('CREATE INDEX IDX_790DCDB62576E0FD ON project_contract_document (contract_id)');
        $this->addSql('CREATE INDEX IDX_790DCDB693CB796C ON project_contract_document (file_id)');
        $this->addSql('CREATE INDEX IDX_790DCDB6A7B6C524 ON project_contract_document (attached_by_id)');
        $this->addSql('ALTER TABLE project_contract_document ADD CONSTRAINT FK_CONTRACT_DOCUMENT_CONTRACT FOREIGN KEY (contract_id) REFERENCES project_contract (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_contract_document ADD CONSTRAINT FK_CONTRACT_DOCUMENT_FILE FOREIGN KEY (file_id) REFERENCES file_storage_file (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_contract_document ADD CONSTRAINT FK_CONTRACT_DOCUMENT_ACTOR FOREIGN KEY (attached_by_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');

        $this->addSql('ALTER TABLE estimate ADD contract_id UUID DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D2EA46072576E0FD ON estimate (contract_id)');
        $this->addSql('ALTER TABLE estimate ADD CONSTRAINT FK_ESTIMATE_CONTRACT FOREIGN KEY (contract_id) REFERENCES project_contract (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE estimate_import ADD contract_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_96E2500D2576E0FD ON estimate_import (contract_id)');
        $this->addSql('ALTER TABLE estimate_import ADD CONSTRAINT FK_ESTIMATE_IMPORT_CONTRACT FOREIGN KEY (contract_id) REFERENCES project_contract (id) ON DELETE RESTRICT NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE estimate DROP CONSTRAINT FK_ESTIMATE_CONTRACT');
        $this->addSql('ALTER TABLE estimate_import DROP CONSTRAINT FK_ESTIMATE_IMPORT_CONTRACT');
        $this->addSql('DROP INDEX UNIQ_D2EA46072576E0FD');
        $this->addSql('DROP INDEX IDX_96E2500D2576E0FD');
        $this->addSql('ALTER TABLE estimate DROP COLUMN contract_id');
        $this->addSql('ALTER TABLE estimate_import DROP COLUMN contract_id');
        $this->addSql('DROP TABLE project_contract_document');
        $this->addSql('DROP TABLE project_contract');
    }
}
