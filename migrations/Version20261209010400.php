<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209010400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add optional product color and size and allow uncategorized products.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product MODIFY category_id INT DEFAULT NULL, ADD color VARCHAR(100) DEFAULT NULL, ADD size VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            (int) $this->connection->fetchOne('SELECT COUNT(*) FROM product WHERE category_id IS NULL') > 0,
            'Cannot require a product category while uncategorized products exist.',
        );

        $this->addSql('ALTER TABLE product MODIFY category_id INT NOT NULL, DROP color, DROP size');
    }
}
