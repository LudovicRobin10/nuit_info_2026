<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203211438 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create persistent token wallets for authenticated users.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE token_wallet (owner_identifier VARCHAR(255) NOT NULL, balance INT NOT NULL DEFAULT 0, PRIMARY KEY(owner_identifier), CONSTRAINT chk_token_wallet_balance CHECK (balance >= 0))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE token_wallet');
    }
}
