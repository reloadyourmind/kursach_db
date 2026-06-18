DROP PROCEDURE IF EXISTS sp_restore_database_log;
CREATE PROCEDURE sp_restore_database_log(IN p_backup_filename VARCHAR(255), IN p_user_id INT)
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (p_user_id, 'RESTORE', 'database', NULL, NULL, JSON_OBJECT('filename', p_backup_filename), NOW());
END
