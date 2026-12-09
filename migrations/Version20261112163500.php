<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261112163500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow email verification to be pending for new users.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user CHANGE verified_at verified_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE user SET verified_at = CURRENT_TIMESTAMP WHERE verified_at IS NULL');
        $this->addSql('ALTER TABLE user CHANGE verified_at verified_at DATETIME NOT NULL');
    }
}
