<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261013141910 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет заказчиков и реквизиты для договоров.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE project_customer (id UUID NOT NULL, title VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, deleted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, user_created_id UUID NOT NULL, user_updated_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_BC7705D2F987D8A8 ON project_customer (user_created_id)');
        $this->addSql('CREATE INDEX IDX_BC7705D2316B011F ON project_customer (user_updated_id)');
        $this->addSql('CREATE TABLE project_customer_requisite (id UUID NOT NULL, type VARCHAR(32) NOT NULL, value VARCHAR(1000) NOT NULL, customer_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_customer_requisite_type ON project_customer_requisite (customer_id, type)');
        $this->addSql('CREATE INDEX IDX_702DD3709395C3F3 ON project_customer_requisite (customer_id)');
        $this->addSql('ALTER TABLE project_customer ADD CONSTRAINT FK_BC7705D2F987D8A8 FOREIGN KEY (user_created_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_customer ADD CONSTRAINT FK_BC7705D2316B011F FOREIGN KEY (user_updated_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_customer_requisite ADD CONSTRAINT FK_702DD3709395C3F3 FOREIGN KEY (customer_id) REFERENCES project_customer (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE project_contract ADD customer_id UUID NOT NULL');
        $this->addSql('ALTER TABLE project_contract ADD CONSTRAINT FK_D4C1A3829395C3F3 FOREIGN KEY (customer_id) REFERENCES project_customer (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_D4C1A3829395C3F3 ON project_contract (customer_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE project_contract DROP CONSTRAINT FK_D4C1A3829395C3F3');
        $this->addSql('DROP INDEX IDX_D4C1A3829395C3F3');
        $this->addSql('ALTER TABLE project_contract DROP customer_id');
        $this->addSql('ALTER TABLE project_customer_requisite DROP CONSTRAINT FK_702DD3709395C3F3');
        $this->addSql('ALTER TABLE project_customer DROP CONSTRAINT FK_BC7705D2F987D8A8');
        $this->addSql('ALTER TABLE project_customer DROP CONSTRAINT FK_BC7705D2316B011F');
        $this->addSql('DROP TABLE project_customer_requisite');
        $this->addSql('DROP TABLE project_customer');
    }
}
