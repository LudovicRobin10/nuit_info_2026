<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE token_wallet ADD id INT AUTO_INCREMENT NOT NULL, ADD user_id INT NOT NULL, DROP owner_identifier, DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
        $this->addSql('ALTER TABLE token_wallet ADD CONSTRAINT FK_7D103D1DA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7D103D1DA76ED395 ON token_wallet (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE token_wallet DROP FOREIGN KEY FK_7D103D1DA76ED395');
        $this->addSql('DROP INDEX UNIQ_7D103D1DA76ED395 ON token_wallet');
        $this->addSql('ALTER TABLE token_wallet MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE token_wallet ADD owner_identifier VARCHAR(255) NOT NULL, DROP id, DROP user_id, DROP PRIMARY KEY, ADD PRIMARY KEY (owner_identifier)');
    }
}
