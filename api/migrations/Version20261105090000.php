<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261105090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет ответственного пользователя складу';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_warehouse ADD user_responsible_id UUID DEFAULT NULL');
        $this->addSql('UPDATE inventory_warehouse SET user_responsible_id = user_created_id');
        $this->addSql('ALTER TABLE inventory_warehouse ALTER user_responsible_id SET NOT NULL');
        $this->addSql('ALTER TABLE inventory_warehouse ADD CONSTRAINT FK_INVENTORY_WAREHOUSE_RESPONSIBLE FOREIGN KEY (user_responsible_id) REFERENCES identity_user (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_INVENTORY_WAREHOUSE_RESPONSIBLE ON inventory_warehouse (user_responsible_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_INVENTORY_WAREHOUSE_RESPONSIBLE');
        $this->addSql('ALTER TABLE inventory_warehouse DROP CONSTRAINT FK_INVENTORY_WAREHOUSE_RESPONSIBLE');
        $this->addSql('ALTER TABLE inventory_warehouse DROP user_responsible_id');
    }
}
