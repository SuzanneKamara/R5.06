<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125093500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prevent duplicate saved wishlists for a user.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SAVED_USER_WISHLIST ON saved (user_id, wishlist_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_SAVED_USER_WISHLIST ON saved');
    }
}
