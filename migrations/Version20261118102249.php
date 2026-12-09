<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118102249 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE wishlist ADD image_id INT DEFAULT NULL');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              wishlist
            ADD
              CONSTRAINT FK_9CE12A313DA5256D FOREIGN KEY (image_id) REFERENCES image (id)
        SQL);
        $this->addSql('CREATE INDEX IDX_9CE12A313DA5256D ON wishlist (image_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE wishlist DROP FOREIGN KEY FK_9CE12A313DA5256D');
        $this->addSql('DROP INDEX IDX_9CE12A313DA5256D ON wishlist');
        $this->addSql('ALTER TABLE wishlist DROP image_id');
    }
}
