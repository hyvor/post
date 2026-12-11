<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260801000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sending_duration to issues';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE issues ADD COLUMN sending_duration TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE issues DROP COLUMN sending_duration');
    }
}
