<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Snapshot the sending profile on sent issues, and keep sent issues when their sending profile is deleted';
    }

    public function up(Schema $schema): void
    {
        // from_email, from_name, reply_to_email already exist (unused until now)
        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                ADD COLUMN brand_name TEXT DEFAULT NULL,
                ADD COLUMN brand_logo TEXT DEFAULT NULL,
                ADD COLUMN brand_url TEXT DEFAULT NULL;
            SQL
        );

        // backfill: the current values of the profile are the best data we have
        $this->addSql(
            <<<SQL
            UPDATE issues SET
                from_email = sending_profiles.from_email,
                from_name = sending_profiles.from_name,
                reply_to_email = sending_profiles.reply_to_email,
                brand_name = sending_profiles.brand_name,
                brand_logo = sending_profiles.brand_logo,
                brand_url = sending_profiles.brand_url
            FROM sending_profiles
            WHERE sending_profiles.id = issues.sending_profile_id
                AND issues.status NOT IN ('draft', 'scheduled')
                AND issues.from_email IS NULL;
            SQL
        );

        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                ALTER COLUMN sending_profile_id DROP NOT NULL,
                DROP CONSTRAINT issues_sending_profile_id_fkey,
                ADD CONSTRAINT issues_sending_profile_id_fkey
                    FOREIGN KEY (sending_profile_id) REFERENCES sending_profiles(id) ON DELETE SET NULL;
            SQL
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                DROP CONSTRAINT issues_sending_profile_id_fkey,
                ADD CONSTRAINT issues_sending_profile_id_fkey
                    FOREIGN KEY (sending_profile_id) REFERENCES sending_profiles(id);
            SQL
        );
        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                DROP COLUMN brand_name,
                DROP COLUMN brand_logo,
                DROP COLUMN brand_url;
            SQL
        );
    }
}
