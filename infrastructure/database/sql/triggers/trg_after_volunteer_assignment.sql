DROP TRIGGER IF EXISTS trg_after_volunteer_assignment;
CREATE TRIGGER trg_after_volunteer_assignment
AFTER INSERT ON volunteer_assignments
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (
        NULL,
        'INSERT',
        'volunteer_assignments',
        NEW.id,
        NULL,
        JSON_OBJECT('volunteer_id', NEW.volunteer_id, 'project_id', NEW.project_id, 'role', NEW.role),
        NOW()
    );
END
