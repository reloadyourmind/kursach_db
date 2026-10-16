<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250618040000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add image_name to charities and projects for photo uploads';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        $charities = $schemaManager->introspectTable('charities');
        if (!$charities->hasColumn('image_name')) {
            $this->addSql('ALTER TABLE charities ADD image_name VARCHAR(255) DEFAULT NULL');
        }

        $projects = $schemaManager->introspectTable('projects');
        if (!$projects->hasColumn('image_name')) {
            $this->addSql('ALTER TABLE projects ADD image_name VARCHAR(255) DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE charities DROP image_name');
        $this->addSql('ALTER TABLE projects DROP image_name');
    }
}
