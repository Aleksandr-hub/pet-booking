<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251113193015 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bookings (id CHAR(36) NOT NULL COMMENT \'(DC2Type:guid)\', hotel_id VARCHAR(36) NOT NULL, guest_id VARCHAR(36) NOT NULL, room_id VARCHAR(36) NOT NULL, status VARCHAR(32) NOT NULL, source VARCHAR(32) NOT NULL, check_in DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', check_out DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', adults INT NOT NULL, children_ages JSON NOT NULL, base_price_amount INT NOT NULL, extras_total_amount INT NOT NULL, total_amount INT NOT NULL, currency VARCHAR(3) NOT NULL, periods JSON NOT NULL, extras JSON NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('DROP INDEX IDX_5C7833DCA76ED395 ON password_reset_tokens');
        $this->addSql('ALTER TABLE password_reset_tokens RENAME INDEX uniq_5c7833dc2b2c5c51 TO UNIQ_3967A216B3BC57DA');
        $this->addSql('DROP INDEX IDX_C74F219FA76ED395 ON refresh_tokens');
        $this->addSql('ALTER TABLE refresh_tokens RENAME INDEX uniq_c74f219f2b2c5c51 TO UNIQ_9BACE7E1B3BC57DA');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE bookings');
        $this->addSql('CREATE INDEX IDX_5C7833DCA76ED395 ON password_reset_tokens (user_id)');
        $this->addSql('ALTER TABLE password_reset_tokens RENAME INDEX uniq_3967a216b3bc57da TO UNIQ_5C7833DC2B2C5C51');
        $this->addSql('CREATE INDEX IDX_C74F219FA76ED395 ON refresh_tokens (user_id)');
        $this->addSql('ALTER TABLE refresh_tokens RENAME INDEX uniq_9bace7e1b3bc57da TO UNIQ_C74F219F2B2C5C51');
    }
}
