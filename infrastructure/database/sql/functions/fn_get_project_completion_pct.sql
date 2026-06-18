DROP FUNCTION IF EXISTS fn_get_project_completion_pct;
CREATE FUNCTION fn_get_project_completion_pct(p_project_id INT) RETURNS DECIMAL(5,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_target DECIMAL(12,2);
    DECLARE v_current DECIMAL(12,2);

    SELECT target_budget, current_budget INTO v_target, v_current
    FROM projects
    WHERE id = p_project_id;

    IF v_target IS NULL OR v_target <= 0 THEN
        RETURN 0;
    END IF;

    RETURN LEAST(100, ROUND(v_current / v_target * 100, 2));
END
