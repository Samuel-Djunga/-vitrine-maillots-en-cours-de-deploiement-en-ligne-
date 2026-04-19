<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331021500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Renomme l index contact_message pour synchroniser Doctrine';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message RENAME INDEX idx_14a0948ba76ed395 TO IDX_2C9211FEA76ED395');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message RENAME INDEX IDX_2C9211FEA76ED395 TO idx_14a0948ba76ed395');
    }
}
