<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавляет ожидаемые значения и выбор нормы для разрешения импорта сметы.
 */
final class Version20261013184250 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет фиксацию решения по норме каталога для строк предпросмотра.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_rate_decision VARCHAR(32) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_target_metric_rate NUMERIC(18, 6) DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_expected_product_id BIGINT DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_expected_metric_id BIGINT DEFAULT NULL');
        $this->addSql('ALTER TABLE estimate_import_row ADD catalog_expected_metric_rate NUMERIC(18, 6) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_rate_decision');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_target_metric_rate');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_expected_product_id');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_expected_metric_id');
        $this->addSql('ALTER TABLE estimate_import_row DROP catalog_expected_metric_rate');
    }
}
