DROP FUNCTION IF EXISTS fn_get_donor_tier;
CREATE FUNCTION fn_get_donor_tier(p_donor_id INT) RETURNS VARCHAR(20)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;

    SELECT COALESCE(SUM(amount), 0) INTO v_total
    FROM donations
    WHERE donor_id = p_donor_id AND status = 'completed';

    IF v_total >= 10000 THEN
        RETURN 'Gold';
    ELSEIF v_total >= 3000 THEN
        RETURN 'Silver';
    ELSE
        RETURN 'Bronze';
    END IF;
END
