DROP FUNCTION IF EXISTS fn_get_total_donations;
CREATE FUNCTION fn_get_total_donations(p_charity_id INT) RETURNS DECIMAL(12,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;

    SELECT COALESCE(SUM(amount), 0) INTO v_total
    FROM donations
    WHERE charity_id = p_charity_id AND status = 'completed';

    RETURN v_total;
END
