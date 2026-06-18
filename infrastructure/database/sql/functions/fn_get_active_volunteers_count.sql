DROP FUNCTION IF EXISTS fn_get_active_volunteers_count;
CREATE FUNCTION fn_get_active_volunteers_count(p_charity_id INT) RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT DEFAULT 0;

    SELECT COUNT(DISTINCT va.volunteer_id) INTO v_count
    FROM volunteer_assignments va
    INNER JOIN projects p ON p.id = va.project_id
    WHERE p.charity_id = p_charity_id
      AND (va.end_date IS NULL OR va.end_date >= CURDATE());

    RETURN v_count;
END
