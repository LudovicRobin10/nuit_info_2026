<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203214423 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE carte (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, resume VARCHAR(500) NOT NULL, description LONGTEXT NOT NULL, annee INT NOT NULL, date_evenement DATE DEFAULT NULL, lieu VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, valeur_jetons INT DEFAULT 10 NOT NULL, rarete VARCHAR(20) NOT NULL, statut_verification VARCHAR(20) NOT NULL, categorie_id INT NOT NULL, INDEX IDX_BAD4FFFDDE92C5CF (annee), INDEX IDX_BAD4FFFDBCF5E72D (categorie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE carte_source (id INT AUTO_INCREMENT NOT NULL, extrait_cite LONGTEXT DEFAULT NULL, date_verification DATE DEFAULT NULL, carte_id INT NOT NULL, source_id INT NOT NULL, UNIQUE INDEX uniq_carte_source (carte_id, source_id), INDEX IDX_496E1F42C9C7CEB6 (carte_id), INDEX IDX_496E1F42953C1C61 (source_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, couleur VARCHAR(7) DEFAULT NULL, icone VARCHAR(50) DEFAULT NULL, UNIQUE INDEX UNIQ_497DD634A4D60759 (libelle), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE source (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, url VARCHAR(500) NOT NULL, editeur VARCHAR(150) DEFAULT NULL, date_publication DATE DEFAULT NULL, fiabilite SMALLINT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE carte ADD CONSTRAINT FK_BAD4FFFDBCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id)');
        $this->addSql('ALTER TABLE carte_source ADD CONSTRAINT FK_496E1F42C9C7CEB6 FOREIGN KEY (carte_id) REFERENCES carte (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE carte_source ADD CONSTRAINT FK_496E1F42953C1C61 FOREIGN KEY (source_id) REFERENCES source (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE carte DROP FOREIGN KEY FK_BAD4FFFDBCF5E72D');
        $this->addSql('ALTER TABLE carte_source DROP FOREIGN KEY FK_496E1F42C9C7CEB6');
        $this->addSql('ALTER TABLE carte_source DROP FOREIGN KEY FK_496E1F42953C1C61');
        $this->addSql('DROP TABLE carte');
        $this->addSql('DROP TABLE carte_source');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE source');
    }
}
