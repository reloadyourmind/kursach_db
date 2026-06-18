---
name: charity-db-routines
description: >-
  Implements MariaDB triggers, stored procedures, and functions for the Charity
  Organization Management System course project (exactly 7 of each). Use when the
  user asks to create or modify DB triggers, procedures, functions, stored
  routines, audit logging at DB level, or integrate CALL/sp calls from Symfony
  via Doctrine DBAL.
---

# Charity DB Routines (Triggers, Procedures, Functions)

## Scope

Course requirement: **exactly 7 triggers**, **7 stored procedures**, **7 functions** on MariaDB 10.11 for project `kursach` (15 tables, `audit_logs` for journaling).

Read before coding:
- `master-spec.md` §2.2–2.4 — business definitions
- `src/Entity/` — actual table/column names
- `.cursorrules` — Doctrine DBAL for routines, not ORM

## File layout

```
infrastructure/database/sql/
├── triggers/
│   ├── trg_after_donation_insert.sql
│   └── ...
├── procedures/
│   ├── sp_generate_monthly_report.sql
│   └── ...
├── functions/
│   ├── fn_get_total_donations.sql
│   └── ...
└── install.sql              # optional master script (SOURCE all files)
```

Also add a Doctrine migration that executes the same SQL (idempotent `DROP … IF EXISTS` + `CREATE`).

## Workflow checklist

Copy and track:

```
- [ ] 1. Verify schema matches entities (projects.current_budget, audit_logs JSON, etc.)
- [ ] 2. Write 7 trigger SQL files
- [ ] 3. Write 7 procedure SQL files
- [ ] 4. Write 7 function SQL files
- [ ] 5. Create migration VersionXXXXXXXXXXXX.php with all SQL
- [ ] 6. Apply: docker compose exec php php bin/console doctrine:migrations:migrate
- [ ] 7. Verify counts: bash .cursor/skills/charity-db-routines/scripts/verify-routines.sh
- [ ] 8. Wire Symfony services (ReportService, BackupService) to CALL procedures / SELECT functions
- [ ] 9. Smoke-test critical paths (donation insert → budget update, audit log rows)
```

## Required objects (names are mandatory)

### Triggers (7)

| Name | Event | Purpose |
|------|-------|---------|
| `trg_after_donation_insert` | AFTER INSERT on `project_donations` | Increase `projects.current_budget` by `amount_allocated` |
| `trg_after_donation_delete` | AFTER DELETE on `project_donations` | Decrease `projects.current_budget` |
| `trg_before_project_insert` | BEFORE INSERT on `projects` | Reject if `start_date >= end_date` (when end_date set) |
| `trg_after_charity_update` | AFTER UPDATE on `charities` | Insert row into `audit_logs` |
| `trg_before_assistance_insert` | BEFORE INSERT on `assistance_provided` | For `assistance_type='financial'`, verify charity has enough funds |
| `trg_after_volunteer_assignment` | AFTER INSERT on `volunteer_assignments` | Log assignment in `audit_logs` |
| `trg_after_user_role_change` | AFTER UPDATE on `users` | Log role change when `role_id` changes |

### Procedures (7)

| Name | Purpose |
|------|---------|
| `sp_create_db_backup` | Log backup event (filename, user) |
| `sp_generate_monthly_report` | `(IN p_year INT, IN p_month INT)` — donations vs assistance aggregates |
| `sp_allocate_donation` | `(IN p_donation_id INT)` — split undirected donation across active charity projects |
| `sp_archive_completed_projects` | Set `status='archived'` where `end_date < CURDATE()` and status active |
| `sp_add_charity_with_manager` | Transaction: insert charity + assign manager user |
| `sp_transfer_project_funds` | `(IN p_from_project_id INT, IN p_to_project_id INT, IN p_amount DECIMAL(12,2))` |
| `sp_restore_database_log` | `(IN p_backup_filename VARCHAR(255), IN p_user_id INT)` |

### Functions (7)

| Name | Returns | Purpose |
|------|---------|---------|
| `fn_get_total_donations(p_charity_id INT)` | DECIMAL(12,2) | Sum completed donations for charity |
| `fn_get_project_completion_pct(p_project_id INT)` | DECIMAL(5,2) | `current_budget / target_budget * 100` |
| `fn_get_active_volunteers_count(p_charity_id INT)` | INT | Active assignments on charity projects |
| `fn_calc_administrative_costs(p_charity_id INT, p_year INT)` | DECIMAL(12,2) | Admin costs as % of yearly donations (use 5% default) |
| `fn_get_donor_tier(p_donor_id INT)` | VARCHAR(20) | Gold ≥10000, Silver ≥3000, else Bronze |
| `fn_get_beneficiary_total_assistance(p_beneficiary_id INT)` | DECIMAL(12,2) | Sum `assistance_provided.amount_value` |
| `fn_is_project_active(p_project_id INT)` | TINYINT | 1 if status active and dates valid |

Full SQL templates: [reference.md](reference.md)

## SQL conventions

- **Delimiter**: use `DELIMITER $$` in standalone `.sql` files; in PHP migrations use `$this->addSql('…')` per statement without delimiter changes when possible.
- **Idempotent migration**: always prefix with `DROP TRIGGER IF EXISTS`, `DROP PROCEDURE IF EXISTS`, `DROP FUNCTION IF EXISTS`.
- **Money**: `DECIMAL(12,2)`; compare with `status = 'completed'` for donations.
- **Audit log insert** (reuse pattern):

```sql
INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
VALUES (NULL, 'UPDATE', 'charities', NEW.id, JSON_OBJECT(...), JSON_OBJECT(...), NOW());
```

- **SIGNAL for validation** (MariaDB):

```sql
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'start_date must be before end_date';
```

- **Fund check** (charity balance = donations − financial assistance):

```sql
SELECT COALESCE(SUM(d.amount), 0) - COALESCE((
    SELECT SUM(a.amount_value) FROM assistance_provided a
    WHERE a.charity_id = p_charity_id AND a.assistance_type = 'financial'
), 0) INTO v_balance FROM donations d
WHERE d.charity_id = p_charity_id AND d.status = 'completed';
```

## Doctrine migration pattern

```php
public function up(Schema $schema): void
{
    $this->addSql('DROP TRIGGER IF EXISTS trg_after_donation_insert');
    $this->addSql(<<<'SQL'
        CREATE TRIGGER trg_after_donation_insert
        AFTER INSERT ON project_donations
        FOR EACH ROW
        BEGIN
            UPDATE projects SET current_budget = current_budget + NEW.amount_allocated
            WHERE id = NEW.project_id;
        END
        SQL);
    // ... repeat for all 21 objects
}

public function isTransactional(): bool
{
    return false; // required for MariaDB triggers/procedures in migrations
}
```

## Symfony integration (DBAL)

**Procedure call:**

```php
$this->connection->executeStatement(
    'CALL sp_generate_monthly_report(?, ?)',
    [$year, $month]
);
$rows = $this->connection->fetchAllAssociative('SELECT * FROM tmp_monthly_report');
```

If procedure returns via temp table or OUT params, document in procedure SQL.

**Function call:**

```php
$total = $this->connection->fetchOne(
    'SELECT fn_get_total_donations(?)',
    [$charityId]
);
```

Place calls in `src/Service/`, not controllers. Existing stubs: `ReportService`, `BackupService`.

## Testing

```bash
# Apply migration
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

# Verify 7+7+7
bash .cursor/skills/charity-db-routines/scripts/verify-routines.sh

# Manual trigger test
docker compose exec database mariadb -u charity_user -psecret charity_db -e "
  SELECT id, current_budget FROM projects LIMIT 1;
  INSERT INTO project_donations (donation_id, project_id, amount_allocated)
  VALUES (1, 1, 100.00);
  SELECT id, current_budget FROM projects WHERE id=1;
"
```

## Common mistakes

- Updating `projects.current_budget` on `donations` insert instead of `project_donations` insert.
- Forgetting `isTransactional(): false` in migration → implicit commit errors.
- Using PostgreSQL syntax (`RETURNS TRIGGER`, `$$` plpgsql) — project is **MariaDB**.
- Creating 8th routine — course requires **exactly 7** of each type.
- Logging audit without JSON — use `JSON_OBJECT()` / `JSON_QUOTE()` for `old_data`/`new_data`.

## Additional resources

- Detailed SQL skeletons: [reference.md](reference.md)
- Project spec: `master-spec.md`
- Verification script: [scripts/verify-routines.sh](scripts/verify-routines.sh)
