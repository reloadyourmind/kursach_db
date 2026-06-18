<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250618010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add ROLE_VOLUNTEER and link volunteers to users';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $volunteers = $schemaManager->introspectTable('volunteers');

        if (!$volunteers->hasColumn('user_id')) {
            $this->addSql('ALTER TABLE volunteers ADD user_id INT DEFAULT NULL');
            $this->addSql('ALTER TABLE volunteers ADD CONSTRAINT FK_4DD1510DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_4DD1510DA76ED395 ON volunteers (user_id)');
        }

        $this->addSql("INSERT INTO roles (name, description) SELECT 'ROLE_VOLUNTEER', 'Волонтёр' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'ROLE_VOLUNTEER')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE volunteers DROP FOREIGN KEY FK_4DD1510DA76ED395');
        $this->addSql('DROP INDEX UNIQ_4DD1510DA76ED395 ON volunteers');
        $this->addSql('ALTER TABLE volunteers DROP user_id');
        $this->addSql("DELETE FROM roles WHERE name = 'ROLE_VOLUNTEER'");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
