DROP TRIGGER IF EXISTS trg_after_user_role_change;
CREATE TRIGGER trg_after_user_role_change
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF OLD.role_id <> NEW.role_id THEN
        INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
        VALUES (
            NEW.id,
            'UPDATE',
            'users',
            NEW.id,
            JSON_OBJECT('role_id', OLD.role_id),
            JSON_OBJECT('role_id', NEW.role_id),
            NOW()
        );
    END IF;
END
