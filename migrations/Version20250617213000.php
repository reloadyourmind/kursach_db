<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250617213000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Full domain schema: charities, donations, projects, volunteers, audit_logs and related tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE categories (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE charities (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, reg_number VARCHAR(50) NOT NULL, foundation_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', description LONGTEXT DEFAULT NULL, contact_info LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_D3D94662F237733 (reg_number), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE charity_categories (charity_id INT NOT NULL, category_id INT NOT NULL, INDEX IDX_154A6F26F5C97E37 (charity_id), INDEX IDX_154A6F2612469DE2 (category_id), PRIMARY KEY(charity_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE donors (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, type VARCHAR(20) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE donations (id INT AUTO_INCREMENT NOT NULL, donor_id INT NOT NULL, charity_id INT NOT NULL, amount NUMERIC(12, 2) NOT NULL, donation_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', purpose VARCHAR(255) DEFAULT NULL, status VARCHAR(20) NOT NULL, INDEX IDX_CDE989623DD7B7A7 (donor_id), INDEX IDX_CDE98962F5C97E37 (charity_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE projects (id INT AUTO_INCREMENT NOT NULL, charity_id INT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, start_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', end_date DATE DEFAULT NULL COMMENT \'(DC2Type:date_immutable)\', target_budget NUMERIC(12, 2) NOT NULL, current_budget NUMERIC(12, 2) NOT NULL, status VARCHAR(20) NOT NULL, INDEX IDX_5C93B3A4F5C97E37 (charity_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE project_donations (donation_id INT NOT NULL, project_id INT NOT NULL, amount_allocated NUMERIC(12, 2) NOT NULL, INDEX IDX_DCD5CCB54DC1279C (donation_id), INDEX IDX_DCD5CCB5166D1F9C (project_id), PRIMARY KEY(donation_id, project_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE volunteers (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, skills VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE volunteer_assignments (id INT AUTO_INCREMENT NOT NULL, volunteer_id INT NOT NULL, project_id INT NOT NULL, role VARCHAR(100) DEFAULT NULL, hours_worked NUMERIC(8, 2) NOT NULL, start_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', end_date DATE DEFAULT NULL COMMENT \'(DC2Type:date_immutable)\', INDEX IDX_E5A3E2E98EFAB6B1 (volunteer_id), INDEX IDX_E5A3E2E9166D1F9C (project_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE beneficiaries (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, type VARCHAR(50) NOT NULL, contact_info LONGTEXT DEFAULT NULL, needs_description LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE assistance_provided (id INT AUTO_INCREMENT NOT NULL, charity_id INT NOT NULL, beneficiary_id INT NOT NULL, project_id INT DEFAULT NULL, assistance_type VARCHAR(30) NOT NULL, amount_value NUMERIC(12, 2) NOT NULL, date_provided DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', INDEX IDX_305914C7F5C97E37 (charity_id), INDEX IDX_305914C7ECCAAFA0 (beneficiary_id), INDEX IDX_305914C7166D1F9C (project_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE events (id INT AUTO_INCREMENT NOT NULL, charity_id INT NOT NULL, name VARCHAR(255) NOT NULL, event_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\', location VARCHAR(255) DEFAULT NULL, budget NUMERIC(12, 2) DEFAULT NULL, description LONGTEXT DEFAULT NULL, INDEX IDX_5387574AF5C97E37 (charity_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE audit_logs (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, action VARCHAR(50) NOT NULL, table_name VARCHAR(100) NOT NULL, record_id INT DEFAULT NULL, old_data JSON DEFAULT NULL, new_data JSON DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_D62F2858A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE charity_categories ADD CONSTRAINT FK_154A6F26F5C97E37 FOREIGN KEY (charity_id) REFERENCES charities (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE charity_categories ADD CONSTRAINT FK_154A6F2612469DE2 FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE donations ADD CONSTRAINT FK_CDE989623DD7B7A7 FOREIGN KEY (donor_id) REFERENCES donors (id)');
        $this->addSql('ALTER TABLE donations ADD CONSTRAINT FK_CDE98962F5C97E37 FOREIGN KEY (charity_id) REFERENCES charities (id)');
        $this->addSql('ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A4F5C97E37 FOREIGN KEY (charity_id) REFERENCES charities (id)');
        $this->addSql('ALTER TABLE project_donations ADD CONSTRAINT FK_DCD5CCB54DC1279C FOREIGN KEY (donation_id) REFERENCES donations (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_donations ADD CONSTRAINT FK_DCD5CCB5166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE volunteer_assignments ADD CONSTRAINT FK_E5A3E2E98EFAB6B1 FOREIGN KEY (volunteer_id) REFERENCES volunteers (id)');
        $this->addSql('ALTER TABLE volunteer_assignments ADD CONSTRAINT FK_E5A3E2E9166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE assistance_provided ADD CONSTRAINT FK_305914C7F5C97E37 FOREIGN KEY (charity_id) REFERENCES charities (id)');
        $this->addSql('ALTER TABLE assistance_provided ADD CONSTRAINT FK_305914C7ECCAAFA0 FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries (id)');
        $this->addSql('ALTER TABLE assistance_provided ADD CONSTRAINT FK_305914C7166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT FK_5387574AF5C97E37 FOREIGN KEY (charity_id) REFERENCES charities (id)');
        $this->addSql('ALTER TABLE audit_logs ADD CONSTRAINT FK_D62F2858A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE users ADD username VARCHAR(100) DEFAULT NULL');
        $this->addSql('UPDATE users SET username = SUBSTRING_INDEX(email, \'@\', 1) WHERE username IS NULL');
        $this->addSql('ALTER TABLE users MODIFY username VARCHAR(100) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9F85E0677 ON users (username)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE audit_logs DROP FOREIGN KEY FK_D62F2858A76ED395');
        $this->addSql('ALTER TABLE charity_categories DROP FOREIGN KEY FK_154A6F26F5C97E37');
        $this->addSql('ALTER TABLE charity_categories DROP FOREIGN KEY FK_154A6F2612469DE2');
        $this->addSql('ALTER TABLE donations DROP FOREIGN KEY FK_CDE989623DD7B7A7');
        $this->addSql('ALTER TABLE donations DROP FOREIGN KEY FK_CDE98962F5C97E37');
        $this->addSql('ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A4F5C97E37');
        $this->addSql('ALTER TABLE project_donations DROP FOREIGN KEY FK_DCD5CCB54DC1279C');
        $this->addSql('ALTER TABLE project_donations DROP FOREIGN KEY FK_DCD5CCB5166D1F9C');
        $this->addSql('ALTER TABLE volunteer_assignments DROP FOREIGN KEY FK_E5A3E2E98EFAB6B1');
        $this->addSql('ALTER TABLE volunteer_assignments DROP FOREIGN KEY FK_E5A3E2E9166D1F9C');
        $this->addSql('ALTER TABLE assistance_provided DROP FOREIGN KEY FK_305914C7F5C97E37');
        $this->addSql('ALTER TABLE assistance_provided DROP FOREIGN KEY FK_305914C7ECCAAFA0');
        $this->addSql('ALTER TABLE assistance_provided DROP FOREIGN KEY FK_305914C7166D1F9C');
        $this->addSql('ALTER TABLE events DROP FOREIGN KEY FK_5387574AF5C97E37');
        $this->addSql('DROP TABLE audit_logs');
        $this->addSql('DROP TABLE events');
        $this->addSql('DROP TABLE assistance_provided');
        $this->addSql('DROP TABLE beneficiaries');
        $this->addSql('DROP TABLE volunteer_assignments');
        $this->addSql('DROP TABLE volunteers');
        $this->addSql('DROP TABLE project_donations');
        $this->addSql('DROP TABLE projects');
        $this->addSql('DROP TABLE donations');
        $this->addSql('DROP TABLE donors');
        $this->addSql('DROP TABLE charity_categories');
        $this->addSql('DROP TABLE charities');
        $this->addSql('DROP TABLE categories');
        $this->addSql('DROP INDEX UNIQ_1483A5E9F85E0677 ON users');
        $this->addSql('ALTER TABLE users DROP username');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
