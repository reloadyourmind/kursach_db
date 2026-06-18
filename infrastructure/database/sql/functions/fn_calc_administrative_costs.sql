DROP FUNCTION IF EXISTS fn_calc_administrative_costs;
CREATE FUNCTION fn_calc_administrative_costs(p_charity_id INT, p_year INT) RETURNS DECIMAL(12,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_donations DECIMAL(12,2) DEFAULT 0;

    SELECT COALESCE(SUM(amount), 0) INTO v_donations
    FROM donations
    WHERE charity_id = p_charity_id
      AND status = 'completed'
      AND YEAR(donation_date) = p_year;

    RETURN ROUND(v_donations * 0.05, 2);
END
