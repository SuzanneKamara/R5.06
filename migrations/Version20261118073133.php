<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118073133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE product CHANGE brand brand VARCHAR(255) DEFAULT NULL, CHANGE link link VARCHAR(255) DEFAULT NULL, CHANGE image_id image_id INT DEFAULT NULL, CHANGE price price DOUBLE PRECISION DEFAULT NULL, CHANGE description description LONGTEXT DEFAULT NULL, CHANGE brought_at brought_at DATETIME DEFAULT NULL, CHANGE received_at received_at DATETIME DEFAULT NULL, CHANGE inactivated_at inactivated_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE product CHANGE brand brand VARCHAR(255) NOT NULL, CHANGE link link VARCHAR(255) NOT NULL, CHANGE image_id image_id INT NOT NULL, CHANGE price price DOUBLE PRECISION NOT NULL, CHANGE description description LONGTEXT NOT NULL, CHANGE brought_at brought_at DATETIME NOT NULL, CHANGE received_at received_at DATETIME NOT NULL, CHANGE inactivated_at inactivated_at DATETIME NOT NULL');
    }
}
