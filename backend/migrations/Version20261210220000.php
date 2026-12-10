<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

// https://github.com/zenstruck/messenger-monitor-bundle/blob/1.x/UPGRADE.md#080
final class Version20261210220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Upgrade messenger_processed_messages for zenstruck/messenger-monitor-bundle 0.8';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            <<<SQL
            ALTER TABLE messenger_processed_messages
                ADD COLUMN message_id VARCHAR(255) DEFAULT NULL,
                ADD COLUMN correlation_id VARCHAR(255) DEFAULT NULL,
                ADD COLUMN causation_id VARCHAR(255) DEFAULT NULL,
                ADD COLUMN input JSON DEFAULT NULL,
                ALTER COLUMN memory_usage TYPE BIGINT,
                ALTER COLUMN wait_time TYPE BIGINT,
                ALTER COLUMN handle_time TYPE BIGINT;
            SQL
        );
        $this->addSql('CREATE INDEX idx_messenger_processed_messages_message_id ON messenger_processed_messages (message_id)');
        $this->addSql('CREATE INDEX idx_messenger_processed_messages_correlation_id ON messenger_processed_messages (correlation_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_messenger_processed_messages_message_id');
        $this->addSql('DROP INDEX idx_messenger_processed_messages_correlation_id');
        $this->addSql(
            <<<SQL
            ALTER TABLE messenger_processed_messages
                DROP COLUMN message_id,
                DROP COLUMN correlation_id,
                DROP COLUMN causation_id,
                DROP COLUMN input;
            SQL
        );
    }
}
