<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220175110 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the merchant and transaction tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE merchant (id BINARY(16) NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transaction (id BINARY(16) NOT NULL, amount_minor BIGINT NOT NULL, currency VARCHAR(3) NOT NULL, status VARCHAR(20) NOT NULL, card_country VARCHAR(2) DEFAULT NULL, eur_amount_minor BIGINT DEFAULT NULL, fee_minor BIGINT DEFAULT NULL, failure_reason VARCHAR(255) DEFAULT NULL, calculated_at DATETIME DEFAULT NULL, idempotency_key VARCHAR(255) NOT NULL COLLATE `utf8mb4_0900_bin`, request_hash CHAR(64) NOT NULL, bin VARCHAR(8) NOT NULL, created_at DATETIME NOT NULL, merchant_id BINARY(16) NOT NULL, INDEX idx_transaction_merchant_created (merchant_id, created_at, id), INDEX idx_transaction_merchant_status (merchant_id, status, created_at), UNIQUE INDEX uniq_transaction_merchant_key (merchant_id, idempotency_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D16796D554 FOREIGN KEY (merchant_id) REFERENCES merchant (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D16796D554');
        $this->addSql('DROP TABLE merchant');
        $this->addSql('DROP TABLE transaction');
    }
}
