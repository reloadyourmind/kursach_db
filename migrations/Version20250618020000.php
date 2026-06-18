<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250618020000 extends AbstractMigration
{
    private const SQL_BASE = 'infrastructure/database/sql';

    public function getDescription(): string
    {
        return 'Add manager_user_id to charities and install 7 triggers, 7 procedures, 7 functions';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $charities = $schemaManager->introspectTable('charities');

        if (!$charities->hasColumn('manager_user_id')) {
            $this->addSql('ALTER TABLE charities ADD manager_user_id INT DEFAULT NULL');
            $this->addSql('ALTER TABLE charities ADD CONSTRAINT FK_D3D94662A76ED395 FOREIGN KEY (manager_user_id) REFERENCES users (id) ON DELETE SET NULL');
            $this->addSql('CREATE INDEX IDX_D3D94662A76ED395 ON charities (manager_user_id)');
        }

        $projectDir = dirname(__DIR__);

        $files = [
            ...glob($projectDir.'/'.self::SQL_BASE.'/functions/*.sql') ?: [],
            ...glob($projectDir.'/'.self::SQL_BASE.'/procedures/*.sql') ?: [],
            ...glob($projectDir.'/'.self::SQL_BASE.'/triggers/*.sql') ?: [],
        ];

        sort($files);

        foreach ($files as $file) {
            $this->installRoutineFile($file);
        }
    }

    public function down(Schema $schema): void
    {
        $projectDir = dirname(__DIR__);

        $files = [
            ...glob($projectDir.'/'.self::SQL_BASE.'/triggers/*.sql') ?: [],
            ...glob($projectDir.'/'.self::SQL_BASE.'/procedures/*.sql') ?: [],
            ...glob($projectDir.'/'.self::SQL_BASE.'/functions/*.sql') ?: [],
        ];

        rsort($files);

        foreach ($files as $file) {
            $content = trim((string) file_get_contents($file));
            if (preg_match('/^(DROP (?:TRIGGER|PROCEDURE|FUNCTION) IF EXISTS \S+;)/', $content, $matches)) {
                $this->connection->executeStatement($matches[1]);
            }
        }

        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['charities'])) {
            $charities = $schemaManager->introspectTable('charities');
            if ($charities->hasColumn('manager_user_id')) {
                $this->addSql('ALTER TABLE charities DROP FOREIGN KEY FK_D3D94662A76ED395');
                $this->addSql('DROP INDEX IDX_D3D94662A76ED395 ON charities');
                $this->addSql('ALTER TABLE charities DROP manager_user_id');
            }
        }
    }

    public function isTransactional(): bool
    {
        return false;
    }

    private function installRoutineFile(string $path): void
    {
        $content = trim((string) file_get_contents($path));

        if (!preg_match('/^(DROP (?:TRIGGER|PROCEDURE|FUNCTION) IF EXISTS \S+;\s*)(CREATE .+)$/s', $content, $matches)) {
            throw new \RuntimeException(sprintf('Invalid routine SQL file: %s', $path));
        }

        $this->connection->executeStatement($matches[1]);
        $this->connection->executeStatement($matches[2]);
    }
}
