<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261030120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет статус проекта, категорию документа и поля профиля заказчика';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE project_contract ADD status VARCHAR(16) DEFAULT 'active' NOT NULL");
        $this->addSql('ALTER TABLE project_contract ADD completed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql("ALTER TABLE project_contract_document ADD category VARCHAR(16) DEFAULT 'other' NOT NULL");
        $this->addSql('ALTER TABLE project_customer ADD kpp VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE project_customer ADD legal_address VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE project_customer ADD contact_name VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE project_customer ADD phone VARCHAR(32) DEFAULT NULL');
        $this->addSql('ALTER TABLE project_customer ADD email VARCHAR(254) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project_customer DROP kpp, DROP legal_address, DROP contact_name, DROP phone, DROP email');
        $this->addSql('ALTER TABLE project_contract_document DROP category');
        $this->addSql('ALTER TABLE project_contract DROP status, DROP completed_at');
    }
}
