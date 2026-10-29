<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261029090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Привязка зон к складам';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_warehouse_zone ADD warehouse_id BIGINT DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_warehouse_zone ADD CONSTRAINT fk_inventory_zone_warehouse FOREIGN KEY (warehouse_id) REFERENCES inventory_warehouse (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX idx_inventory_zone_warehouse ON inventory_warehouse_zone (warehouse_id)');
        $this->addSql('DROP INDEX uniq_inventory_warehouse_zone_code');
        $this->addSql('CREATE UNIQUE INDEX uniq_inventory_warehouse_zone_code ON inventory_warehouse_zone (warehouse_id, code)');
        $this->addSql(<<<'SQL'
            UPDATE inventory_warehouse_zone z SET warehouse_id = used.warehouse_id
            FROM (
                SELECT l.zone_id, MIN(d.warehouse_id) AS warehouse_id
                FROM inventory_document_line l JOIN inventory_document d ON d.id = l.document_id
                WHERE l.zone_id IS NOT NULL
                GROUP BY l.zone_id HAVING COUNT(DISTINCT d.warehouse_id) = 1
            ) used WHERE used.zone_id = z.id
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_inventory_warehouse_zone_code');
        $this->addSql('CREATE UNIQUE INDEX uniq_inventory_warehouse_zone_code ON inventory_warehouse_zone (code)');
        $this->addSql('ALTER TABLE inventory_warehouse_zone DROP CONSTRAINT fk_inventory_zone_warehouse');
        $this->addSql('DROP INDEX idx_inventory_zone_warehouse');
        $this->addSql('ALTER TABLE inventory_warehouse_zone DROP warehouse_id');
    }
}
