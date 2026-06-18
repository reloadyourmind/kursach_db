DROP PROCEDURE IF EXISTS sp_create_db_backup;
CREATE PROCEDURE sp_create_db_backup(IN p_filename VARCHAR(255), IN p_user_id INT)
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, created_at)
    VALUES (p_user_id, 'BACKUP', 'database', NULL, NULL, JSON_OBJECT('filename', p_filename), NOW());
END
