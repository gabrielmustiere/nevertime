<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207201311 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sca_wallet table (POC SCA, story 002)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE sca_wallet (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, status VARCHAR(16) NOT NULL, public_key CLOB DEFAULT NULL, activation_code VARCHAR(64) DEFAULT NULL, activation_code_expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_9F6CE14BA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9F6CE14BFA574C9A ON sca_wallet (activation_code)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9F6CE14BA76ED395 ON sca_wallet (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE sca_wallet');
    }
}
