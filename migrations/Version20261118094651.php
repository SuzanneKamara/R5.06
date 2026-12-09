<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118094651 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            UPDATE product
            SET image_id = NULL
            WHERE image_id IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM image
                  WHERE image.id = product.image_id
              )
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              followed
            ADD
              CONSTRAINT FK_4D02BC17D956F010 FOREIGN KEY (followed_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              followed
            ADD
              CONSTRAINT FK_4D02BC17AC24F853 FOREIGN KEY (follower_id) REFERENCES user (id)
        SQL);
        $this->addSql('CREATE INDEX IDX_4D02BC17D956F010 ON followed (followed_id)');
        $this->addSql('CREATE INDEX IDX_4D02BC17AC24F853 ON followed (follower_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              product
            ADD
              CONSTRAINT FK_D34A04ADFB8E54CD FOREIGN KEY (wishlist_id) REFERENCES wishlist (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              product
            ADD
              CONSTRAINT FK_D34A04AD12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              product
            ADD
              CONSTRAINT FK_D34A04AD3DA5256D FOREIGN KEY (image_id) REFERENCES image (id)
        SQL);
        $this->addSql('CREATE INDEX IDX_D34A04ADFB8E54CD ON product (wishlist_id)');
        $this->addSql('CREATE INDEX IDX_D34A04AD12469DE2 ON product (category_id)');
        $this->addSql('CREATE INDEX IDX_D34A04AD3DA5256D ON product (image_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              saved
            ADD
              CONSTRAINT FK_F9E3D325A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              saved
            ADD
              CONSTRAINT FK_F9E3D325FB8E54CD FOREIGN KEY (wishlist_id) REFERENCES wishlist (id)
        SQL);
        $this->addSql('CREATE INDEX IDX_F9E3D325A76ED395 ON saved (user_id)');
        $this->addSql('CREATE INDEX IDX_F9E3D325FB8E54CD ON saved (wishlist_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              wishlist
            ADD
              CONSTRAINT FK_9CE12A31A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)
        SQL);
        $this->addSql('CREATE INDEX IDX_9CE12A31A76ED395 ON wishlist (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE followed DROP FOREIGN KEY FK_4D02BC17D956F010');
        $this->addSql('ALTER TABLE followed DROP FOREIGN KEY FK_4D02BC17AC24F853');
        $this->addSql('DROP INDEX IDX_4D02BC17D956F010 ON followed');
        $this->addSql('DROP INDEX IDX_4D02BC17AC24F853 ON followed');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04ADFB8E54CD');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04AD12469DE2');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04AD3DA5256D');
        $this->addSql('DROP INDEX IDX_D34A04ADFB8E54CD ON product');
        $this->addSql('DROP INDEX IDX_D34A04AD12469DE2 ON product');
        $this->addSql('DROP INDEX IDX_D34A04AD3DA5256D ON product');
        $this->addSql('ALTER TABLE saved DROP FOREIGN KEY FK_F9E3D325A76ED395');
        $this->addSql('ALTER TABLE saved DROP FOREIGN KEY FK_F9E3D325FB8E54CD');
        $this->addSql('DROP INDEX IDX_F9E3D325A76ED395 ON saved');
        $this->addSql('DROP INDEX IDX_F9E3D325FB8E54CD ON saved');
        $this->addSql('ALTER TABLE wishlist DROP FOREIGN KEY FK_9CE12A31A76ED395');
        $this->addSql('DROP INDEX IDX_9CE12A31A76ED395 ON wishlist');
    }
}
