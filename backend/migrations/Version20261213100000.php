<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add theme and theme_variables to newsletters';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE newsletters ADD COLUMN theme VARCHAR(50) NOT NULL DEFAULT 'hyvor-ish', ADD COLUMN theme_variables JSONB NOT NULL DEFAULT '{}'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE newsletters DROP COLUMN theme, DROP COLUMN theme_variables');
    }
}
