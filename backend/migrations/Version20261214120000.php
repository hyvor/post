<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Snapshot the sending profile on sent issues, keep sent issues when their sending profile is deleted, and make organization_id NOT NULL';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE issues ADD COLUMN sending_profile_snapshot JSONB DEFAULT NULL');

        // backfill sent issues: the old from_* columns (if ever set), otherwise the current values of the profile
        $this->addSql(
            <<<SQL
            UPDATE issues SET sending_profile_snapshot = jsonb_build_object(
                'from_email', COALESCE(issues.from_email, sending_profiles.from_email),
                'from_name', COALESCE(issues.from_name, sending_profiles.from_name),
                'reply_to_email', COALESCE(issues.reply_to_email, sending_profiles.reply_to_email),
                'brand_name', sending_profiles.brand_name,
                'brand_logo', sending_profiles.brand_logo,
                'brand_url', sending_profiles.brand_url
            )
            FROM sending_profiles
            WHERE sending_profiles.id = issues.sending_profile_id
                AND issues.status NOT IN ('draft', 'scheduled');
            SQL
        );

        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                DROP COLUMN from_email,
                DROP COLUMN from_name,
                DROP COLUMN reply_to_email,
                ALTER COLUMN sending_profile_id DROP NOT NULL,
                DROP CONSTRAINT issues_sending_profile_id_fkey,
                ADD CONSTRAINT issues_sending_profile_id_fkey
                    FOREIGN KEY (sending_profile_id) REFERENCES sending_profiles(id) ON DELETE SET NULL;
            SQL
        );

        // org not null
        $this->addSql('ALTER TABLE newsletters ALTER COLUMN organization_id SET NOT NULL');
        $this->addSql('ALTER TABLE domains ALTER COLUMN organization_id SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE newsletters ALTER COLUMN organization_id DROP NOT NULL');
        $this->addSql('ALTER TABLE domains ALTER COLUMN organization_id DROP NOT NULL');

        $this->addSql(
            <<<SQL
            ALTER TABLE issues
                ADD COLUMN from_email TEXT DEFAULT NULL,
                ADD COLUMN from_name TEXT DEFAULT NULL,
                ADD COLUMN reply_to_email TEXT DEFAULT NULL,
                DROP CONSTRAINT issues_sending_profile_id_fkey,
                ADD CONSTRAINT issues_sending_profile_id_fkey
                    FOREIGN KEY (sending_profile_id) REFERENCES sending_profiles(id);
            SQL
        );
        $this->addSql(
            <<<SQL
            UPDATE issues SET
                from_email = sending_profile_snapshot->>'from_email',
                from_name = sending_profile_snapshot->>'from_name',
                reply_to_email = sending_profile_snapshot->>'reply_to_email'
            WHERE sending_profile_snapshot IS NOT NULL;
            SQL
        );
        $this->addSql('ALTER TABLE issues DROP COLUMN sending_profile_snapshot');
    }
}
