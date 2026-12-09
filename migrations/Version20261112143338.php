<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261112143338 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE wishlist ADD visibility VARCHAR(255) NOT NULL DEFAULT 'everyone'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wishlist DROP visibility');
    }
}
