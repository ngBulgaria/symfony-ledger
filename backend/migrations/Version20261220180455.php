<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220180455 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the user and api_key tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE api_key (id BINARY(16) NOT NULL, key_hash CHAR(64) NOT NULL, revoked_at DATETIME DEFAULT NULL, label VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, merchant_id BINARY(16) NOT NULL, UNIQUE INDEX uniq_api_key_hash (key_hash), INDEX IDX_C912ED9D6796D554 (merchant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, password_hash VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL, merchant_id BINARY(16) DEFAULT NULL, UNIQUE INDEX uniq_user_email (email), INDEX IDX_8D93D6496796D554 (merchant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_key ADD CONSTRAINT FK_C912ED9D6796D554 FOREIGN KEY (merchant_id) REFERENCES merchant (id)');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D6496796D554 FOREIGN KEY (merchant_id) REFERENCES merchant (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE api_key DROP FOREIGN KEY FK_C912ED9D6796D554');
        $this->addSql('ALTER TABLE user DROP FOREIGN KEY FK_8D93D6496796D554');
        $this->addSql('DROP TABLE api_key');
        $this->addSql('DROP TABLE user');
    }
}
