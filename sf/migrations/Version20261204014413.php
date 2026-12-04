<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204014413 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE decision_controle (id INT AUTO_INCREMENT NOT NULL, scenario VARCHAR(30) NOT NULL, simulation TINYINT NOT NULL, statut_initial VARCHAR(20) NOT NULL, statut_estime VARCHAR(20) NOT NULL, choix VARCHAR(30) NOT NULL, motif LONGTEXT NOT NULL, preuve JSON NOT NULL, cree_le DATETIME NOT NULL, carte_id INT NOT NULL, auteur_id INT DEFAULT NULL, INDEX IDX_83E5F650AF820231 (cree_le), INDEX IDX_83E5F650C9C7CEB6 (carte_id), INDEX IDX_83E5F65060BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE decision_controle ADD CONSTRAINT FK_83E5F650C9C7CEB6 FOREIGN KEY (carte_id) REFERENCES carte (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE decision_controle ADD CONSTRAINT FK_83E5F65060BB6FE6 FOREIGN KEY (auteur_id) REFERENCES app_user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE decision_controle DROP FOREIGN KEY FK_83E5F650C9C7CEB6');
        $this->addSql('ALTER TABLE decision_controle DROP FOREIGN KEY FK_83E5F65060BB6FE6');
        $this->addSql('DROP TABLE decision_controle');
    }
}
