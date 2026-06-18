<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250618030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link donors to users for donor cabinet';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $donors = $schemaManager->introspectTable('donors');

        if (!$donors->hasColumn('user_id')) {
            $this->addSql('ALTER TABLE donors ADD user_id INT DEFAULT NULL');
            $this->addSql('ALTER TABLE donors ADD CONSTRAINT FK_6D87F9E5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_6D87F9E5A76ED395 ON donors (user_id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE donors DROP FOREIGN KEY FK_6D87F9E5A76ED395');
        $this->addSql('DROP INDEX UNIQ_6D87F9E5A76ED395 ON donors');
        $this->addSql('ALTER TABLE donors DROP user_id');
    }
}
