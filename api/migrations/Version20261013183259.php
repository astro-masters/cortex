<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261013183259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет поля исходных данных каталога в staging и позиции смет.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE estimate_import_row ADD account_method VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD is_nominal_material BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD metric_rate NUMERIC(18, 6) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD resolved_metric_id BIGINT DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_product_id BIGINT DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_product_status VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_product_reason VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_metric_rate NUMERIC(18, 6) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_position ADD account_method VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_position ADD is_nominal_material BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE estimate_position ADD metric_rate NUMERIC(18, 6) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE estimate_import_row DROP account_method');
        $this->addSql('ALTER TABLE estimate_import_row DROP is_nominal_material');
        $this->addSql('ALTER TABLE estimate_import_row DROP metric_rate');
        $this->addSql('ALTER TABLE estimate_import_row DROP resolved_metric_id');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_product_id');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_product_status');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_product_reason');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_metric_rate');
        $this->addSql('ALTER TABLE estimate_position DROP account_method');
        $this->addSql('ALTER TABLE estimate_position DROP is_nominal_material');
        $this->addSql('ALTER TABLE estimate_position DROP metric_rate');
    }
}
