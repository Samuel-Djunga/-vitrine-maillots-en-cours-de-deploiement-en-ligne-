<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la table contact_message pour le service contact client';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE contact_message (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, subject VARCHAR(160) NOT NULL, message LONGTEXT NOT NULL, status VARCHAR(30) NOT NULL, response_message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_14A0948BA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE contact_message ADD CONSTRAINT FK_14A0948BA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message DROP FOREIGN KEY FK_14A0948BA76ED395');
        $this->addSql('DROP TABLE contact_message');
    }
}
