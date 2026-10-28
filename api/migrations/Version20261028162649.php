<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261028162649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Связывает склады с договорами и обеспечивает уникальность названий в договоре.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_warehouse ADD contract_id UUID DEFAULT NULL');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              inventory_warehouse
            ADD
              CONSTRAINT FK_6B0F62942576E0FD FOREIGN KEY (contract_id) REFERENCES project_contract (id) ON DELETE RESTRICT NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_inventory_warehouse_contract_title ON inventory_warehouse (contract_id, title)
        SQL);
        $this->addSql('CREATE INDEX IDX_6B0F62942576E0FD ON inventory_warehouse (contract_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_warehouse DROP CONSTRAINT FK_6B0F62942576E0FD');
        $this->addSql('DROP INDEX uniq_inventory_warehouse_contract_title');
        $this->addSql('DROP INDEX IDX_6B0F62942576E0FD');
        $this->addSql('ALTER TABLE inventory_warehouse DROP contract_id');
    }
}
