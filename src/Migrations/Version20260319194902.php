<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260319194902 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (id SERIAL PRIMARY KEY, chat_id BIGINT UNIQUE NOT NULL, username VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
        $this->addSql('CREATE TABLE services (id SERIAL PRIMARY KEY, user_id INTEGER REFERENCES users(id) ON DELETE CASCADE, url VARCHAR(500) NOT NULL, status VARCHAR(50) DEFAULT \'unknown\', last_check TIMESTAMP, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE services');
        $this->addSql('DROP TABLE users');
    }
}
