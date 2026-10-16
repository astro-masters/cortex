<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261008170706 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет метаданные файлов объектного хранилища.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE file_storage_file (
              id UUID NOT NULL,
              object_key VARCHAR(255) NOT NULL,
              original_name VARCHAR(255) NOT NULL,
              media_type VARCHAR(255) NOT NULL,
              size BIGINT NOT NULL,
              checksum_sha256 VARCHAR(64) NOT NULL,
              uploaded_by_id UUID NOT NULL,
              created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_262C468F4DDB172C ON file_storage_file (object_key)');
        $this->addSql('CREATE INDEX idx_file_storage_checksum ON file_storage_file (checksum_sha256)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE file_storage_file');
    }
}
