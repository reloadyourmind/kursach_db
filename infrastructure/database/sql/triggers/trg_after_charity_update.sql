DROP TRIGGER IF EXISTS trg_after_charity_update;
CREATE TRIGGER trg_after_charity_update
AFTER UPDATE ON charities
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (
        NULL,
        'UPDATE',
        'charities',
        NEW.id,
        JSON_OBJECT('name', OLD.name, 'reg_number', OLD.reg_number, 'description', OLD.description),
        JSON_OBJECT('name', NEW.name, 'reg_number', NEW.reg_number, 'description', NEW.description),
        NOW()
    );
END
