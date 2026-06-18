# SQL Reference — Charity DB Routines

Table/column names match current Doctrine entities. Adjust only if migrations changed schema.

## Key tables

| Table | Important columns |
|-------|-------------------|
| `donations` | `amount`, `charity_id`, `donor_id`, `status` (`completed`, `pending`, `cancelled`) |
| `project_donations` | PK (`donation_id`, `project_id`), `amount_allocated` |
| `projects` | `charity_id`, `target_budget`, `current_budget`, `status`, `start_date`, `end_date` |
| `assistance_provided` | `charity_id`, `beneficiary_id`, `assistance_type`, `amount_value` |
| `volunteer_assignments` | `volunteer_id`, `project_id`, `role`, `hours_worked` |
| `users` | `role_id`, `email`, `username` |
| `audit_logs` | `user_id`, `action`, `table_name`, `record_id`, `old_data`, `new_data`, `created_at` |

---

## Trigger skeletons

### trg_after_donation_insert

```sql
DROP TRIGGER IF EXISTS trg_after_donation_insert;
CREATE TRIGGER trg_after_donation_insert
AFTER INSERT ON project_donations
FOR EACH ROW
BEGIN
    UPDATE projects
    SET current_budget = current_budget + NEW.amount_allocated
    WHERE id = NEW.project_id;
END;
```

### trg_after_donation_delete

```sql
DROP TRIGGER IF EXISTS trg_after_donation_delete;
CREATE TRIGGER trg_after_donation_delete
AFTER DELETE ON project_donations
FOR EACH ROW
BEGIN
    UPDATE projects
    SET current_budget = GREATEST(0, current_budget - OLD.amount_allocated)
    WHERE id = OLD.project_id;
END;
```

### trg_before_project_insert

```sql
DROP TRIGGER IF EXISTS trg_before_project_insert;
CREATE TRIGGER trg_before_project_insert
BEFORE INSERT ON projects
FOR EACH ROW
BEGIN
    IF NEW.end_date IS NOT NULL AND NEW.start_date >= NEW.end_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'start_date must be before end_date';
    END IF;
END;
```

Also create `trg_before_project_update` with same logic if updates are allowed (optional; course spec lists insert only).

### trg_after_charity_update

```sql
DROP TRIGGER IF EXISTS trg_after_charity_update;
CREATE TRIGGER trg_after_charity_update
AFTER UPDATE ON charities
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (
        NULL, 'UPDATE', 'charities', NEW.id,
        JSON_OBJECT('name', OLD.name, 'reg_number', OLD.reg_number, 'description', OLD.description),
        JSON_OBJECT('name', NEW.name, 'reg_number', NEW.reg_number, 'description', NEW.description),
        NOW()
    );
END;
```

### trg_before_assistance_insert

```sql
DROP TRIGGER IF EXISTS trg_before_assistance_insert;
CREATE TRIGGER trg_before_assistance_insert
BEFORE INSERT ON assistance_provided
FOR EACH ROW
BEGIN
    DECLARE v_balance DECIMAL(12,2) DEFAULT 0;
    IF NEW.assistance_type = 'financial' THEN
        SELECT COALESCE(SUM(d.amount), 0) INTO v_balance
        FROM donations d
        WHERE d.charity_id = NEW.charity_id AND d.status = 'completed';
        SELECT v_balance - COALESCE(SUM(a.amount_value), 0) INTO v_balance
        FROM assistance_provided a
        WHERE a.charity_id = NEW.charity_id AND a.assistance_type = 'financial';
        IF NEW.amount_value > v_balance THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient charity funds';
        END IF;
    END IF;
END;
```

### trg_after_volunteer_assignment

```sql
DROP TRIGGER IF EXISTS trg_after_volunteer_assignment;
CREATE TRIGGER trg_after_volunteer_assignment
AFTER INSERT ON volunteer_assignments
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (
        NULL, 'INSERT', 'volunteer_assignments', NEW.id,
        NULL,
        JSON_OBJECT('volunteer_id', NEW.volunteer_id, 'project_id', NEW.project_id, 'role', NEW.role),
        NOW()
    );
END;
```

### trg_after_user_role_change

```sql
DROP TRIGGER IF EXISTS trg_after_user_role_change;
CREATE TRIGGER trg_after_user_role_change
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF OLD.role_id <> NEW.role_id THEN
        INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
        VALUES (
            NEW.id, 'UPDATE', 'users', NEW.id,
            JSON_OBJECT('role_id', OLD.role_id),
            JSON_OBJECT('role_id', NEW.role_id),
            NOW()
        );
    END IF;
END;
```

---

## Procedure skeletons

### sp_create_db_backup

```sql
DROP PROCEDURE IF EXISTS sp_create_db_backup;
CREATE PROCEDURE sp_create_db_backup(IN p_filename VARCHAR(255), IN p_user_id INT)
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (p_user_id, 'BACKUP', 'database', NULL, NULL, JSON_OBJECT('filename', p_filename), NOW());
END;
```

### sp_generate_monthly_report

```sql
DROP PROCEDURE IF EXISTS sp_generate_monthly_report;
CREATE PROCEDURE sp_generate_monthly_report(IN p_year INT, IN p_month INT)
BEGIN
    SELECT
        c.id AS charity_id,
        c.name AS charity_name,
        COALESCE(SUM(d.amount), 0) AS total_donations,
        COALESCE((
            SELECT SUM(a.amount_value) FROM assistance_provided a
            WHERE a.charity_id = c.id
              AND YEAR(a.date_provided) = p_year AND MONTH(a.date_provided) = p_month
        ), 0) AS total_assistance
    FROM charities c
    LEFT JOIN donations d ON d.charity_id = c.id
        AND d.status = 'completed'
        AND YEAR(d.donation_date) = p_year AND MONTH(d.donation_date) = p_month
    GROUP BY c.id, c.name;
END;
```

### sp_allocate_donation

```sql
DROP PROCEDURE IF EXISTS sp_allocate_donation;
CREATE PROCEDURE sp_allocate_donation(IN p_donation_id INT)
BEGIN
    DECLARE v_charity_id INT;
    DECLARE v_amount DECIMAL(12,2);
    DECLARE v_per_project DECIMAL(12,2);
    DECLARE v_count INT;

    SELECT charity_id, amount INTO v_charity_id, v_amount
    FROM donations WHERE id = p_donation_id AND status = 'completed';

    SELECT COUNT(*) INTO v_count FROM projects
    WHERE charity_id = v_charity_id AND status = 'active';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active projects for allocation';
    END IF;

    SET v_per_project = v_amount / v_count;

    INSERT INTO project_donations (donation_id, project_id, amount_allocated)
    SELECT p_donation_id, id, v_per_project
    FROM projects WHERE charity_id = v_charity_id AND status = 'active';
END;
```

### sp_archive_completed_projects

```sql
DROP PROCEDURE IF EXISTS sp_archive_completed_projects;
CREATE PROCEDURE sp_archive_completed_projects()
BEGIN
    UPDATE projects
    SET status = 'archived'
    WHERE status = 'active' AND end_date IS NOT NULL AND end_date < CURDATE();
END;
```

### sp_add_charity_with_manager

Requires linking manager to charity — extend schema with `charities.manager_user_id` OR document as application-level only. Minimal version:

```sql
DROP PROCEDURE IF EXISTS sp_add_charity_with_manager;
CREATE PROCEDURE sp_add_charity_with_manager(
    IN p_name VARCHAR(255), IN p_reg_number VARCHAR(50), IN p_manager_user_id INT
)
BEGIN
    DECLARE v_charity_id INT;
    START TRANSACTION;
    INSERT INTO charities (name, reg_number, foundation_date, description, contact_info)
    VALUES (p_name, p_reg_number, CURDATE(), NULL, NULL);
    SET v_charity_id = LAST_INSERT_ID();
    -- If manager_user_id column exists on charities, UPDATE here
    COMMIT;
    SELECT v_charity_id AS charity_id;
END;
```

### sp_transfer_project_funds

```sql
DROP PROCEDURE IF EXISTS sp_transfer_project_funds;
CREATE PROCEDURE sp_transfer_project_funds(
    IN p_from_project_id INT, IN p_to_project_id INT, IN p_amount DECIMAL(12,2)
)
BEGIN
    DECLARE v_from_budget DECIMAL(12,2);
    SELECT current_budget INTO v_from_budget FROM projects WHERE id = p_from_project_id FOR UPDATE;
    IF v_from_budget < p_amount THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient project balance';
    END IF;
    UPDATE projects SET current_budget = current_budget - p_amount WHERE id = p_from_project_id;
    UPDATE projects SET current_budget = current_budget + p_amount WHERE id = p_to_project_id;
END;
```

### sp_restore_database_log

```sql
DROP PROCEDURE IF EXISTS sp_restore_database_log;
CREATE PROCEDURE sp_restore_database_log(IN p_backup_filename VARCHAR(255), IN p_user_id INT)
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (p_user_id, 'RESTORE', 'database', NULL, NULL, JSON_OBJECT('filename', p_backup_filename), NOW());
END;
```

---

## Function skeletons

### fn_get_total_donations

```sql
DROP FUNCTION IF EXISTS fn_get_total_donations;
CREATE FUNCTION fn_get_total_donations(p_charity_id INT) RETURNS DECIMAL(12,2)
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;
    SELECT COALESCE(SUM(amount), 0) INTO v_total
    FROM donations WHERE charity_id = p_charity_id AND status = 'completed';
    RETURN v_total;
END;
```

### fn_get_project_completion_pct

```sql
DROP FUNCTION IF EXISTS fn_get_project_completion_pct;
CREATE FUNCTION fn_get_project_completion_pct(p_project_id INT) RETURNS DECIMAL(5,2)
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_target DECIMAL(12,2);
    DECLARE v_current DECIMAL(12,2);
    SELECT target_budget, current_budget INTO v_target, v_current FROM projects WHERE id = p_project_id;
    IF v_target IS NULL OR v_target <= 0 THEN RETURN 0; END IF;
    RETURN LEAST(100, ROUND(v_current / v_target * 100, 2));
END;
```

### fn_get_active_volunteers_count

```sql
DROP FUNCTION IF EXISTS fn_get_active_volunteers_count;
CREATE FUNCTION fn_get_active_volunteers_count(p_charity_id INT) RETURNS INT
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_count INT DEFAULT 0;
    SELECT COUNT(DISTINCT va.volunteer_id) INTO v_count
    FROM volunteer_assignments va
    INNER JOIN projects p ON p.id = va.project_id
    WHERE p.charity_id = p_charity_id
      AND (va.end_date IS NULL OR va.end_date >= CURDATE());
    RETURN v_count;
END;
```

### fn_calc_administrative_costs

```sql
DROP FUNCTION IF EXISTS fn_calc_administrative_costs;
CREATE FUNCTION fn_calc_administrative_costs(p_charity_id INT, p_year INT) RETURNS DECIMAL(12,2)
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_donations DECIMAL(12,2) DEFAULT 0;
    SELECT COALESCE(SUM(amount), 0) INTO v_donations
    FROM donations
    WHERE charity_id = p_charity_id AND status = 'completed' AND YEAR(donation_date) = p_year;
    RETURN ROUND(v_donations * 0.05, 2);
END;
```

### fn_get_donor_tier

```sql
DROP FUNCTION IF EXISTS fn_get_donor_tier;
CREATE FUNCTION fn_get_donor_tier(p_donor_id INT) RETURNS VARCHAR(20)
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;
    SELECT COALESCE(SUM(amount), 0) INTO v_total
    FROM donations WHERE donor_id = p_donor_id AND status = 'completed';
    IF v_total >= 10000 THEN RETURN 'Gold';
    ELSEIF v_total >= 3000 THEN RETURN 'Silver';
    ELSE RETURN 'Bronze';
    END IF;
END;
```

### fn_get_beneficiary_total_assistance

```sql
DROP FUNCTION IF EXISTS fn_get_beneficiary_total_assistance;
CREATE FUNCTION fn_get_beneficiary_total_assistance(p_beneficiary_id INT) RETURNS DECIMAL(12,2)
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;
    SELECT COALESCE(SUM(amount_value), 0) INTO v_total
    FROM assistance_provided WHERE beneficiary_id = p_beneficiary_id;
    RETURN v_total;
END;
```

### fn_is_project_active

```sql
DROP FUNCTION IF EXISTS fn_is_project_active;
CREATE FUNCTION fn_is_project_active(p_project_id INT) RETURNS TINYINT
DETERMINISTIC READS SQL DATA
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_start DATE;
    DECLARE v_end DATE;
    SELECT status, start_date, end_date INTO v_status, v_start, v_end FROM projects WHERE id = p_project_id;
    IF v_status <> 'active' THEN RETURN 0; END IF;
    IF v_start > CURDATE() THEN RETURN 0; END IF;
    IF v_end IS NOT NULL AND v_end < CURDATE() THEN RETURN 0; END IF;
    RETURN 1;
END;
```
