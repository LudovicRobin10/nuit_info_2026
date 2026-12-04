<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203234834 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE achat_carte (id INT AUTO_INCREMENT NOT NULL, carte_titre VARCHAR(255) NOT NULL, prix_jetons INT NOT NULL, achete_le DATETIME NOT NULL, user_id INT NOT NULL, carte_id INT DEFAULT NULL, INDEX IDX_A2FE8204A76ED395 (user_id), INDEX IDX_A2FE8204C9C7CEB6 (carte_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_collection (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_5B2AA3DEA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE collection_carte (collection_id INT NOT NULL, carte_id INT NOT NULL, INDEX IDX_FD2C47AE514956FD (collection_id), INDEX IDX_FD2C47AEC9C7CEB6 (carte_id), PRIMARY KEY (collection_id, carte_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE achat_carte ADD CONSTRAINT FK_A2FE8204A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE achat_carte ADD CONSTRAINT FK_A2FE8204C9C7CEB6 FOREIGN KEY (carte_id) REFERENCES carte (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE user_collection ADD CONSTRAINT FK_5B2AA3DEA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE collection_carte ADD CONSTRAINT FK_FD2C47AE514956FD FOREIGN KEY (collection_id) REFERENCES user_collection (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE collection_carte ADD CONSTRAINT FK_FD2C47AEC9C7CEB6 FOREIGN KEY (carte_id) REFERENCES carte (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE achat_carte DROP FOREIGN KEY FK_A2FE8204A76ED395');
        $this->addSql('ALTER TABLE achat_carte DROP FOREIGN KEY FK_A2FE8204C9C7CEB6');
        $this->addSql('ALTER TABLE user_collection DROP FOREIGN KEY FK_5B2AA3DEA76ED395');
        $this->addSql('ALTER TABLE collection_carte DROP FOREIGN KEY FK_FD2C47AE514956FD');
        $this->addSql('ALTER TABLE collection_carte DROP FOREIGN KEY FK_FD2C47AEC9C7CEB6');
        $this->addSql('DROP TABLE achat_carte');
        $this->addSql('DROP TABLE user_collection');
        $this->addSql('DROP TABLE collection_carte');
    }
}
