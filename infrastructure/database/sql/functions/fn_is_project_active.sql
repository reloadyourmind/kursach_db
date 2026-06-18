DROP FUNCTION IF EXISTS fn_is_project_active;
CREATE FUNCTION fn_is_project_active(p_project_id INT) RETURNS TINYINT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_start DATE;
    DECLARE v_end DATE;

    SELECT status, start_date, end_date INTO v_status, v_start, v_end
    FROM projects
    WHERE id = p_project_id;

    IF v_status IS NULL OR v_status <> 'active' THEN
        RETURN 0;
    END IF;

    IF v_start > CURDATE() THEN
        RETURN 0;
    END IF;

    IF v_end IS NOT NULL AND v_end < CURDATE() THEN
        RETURN 0;
    END IF;

    RETURN 1;
END
