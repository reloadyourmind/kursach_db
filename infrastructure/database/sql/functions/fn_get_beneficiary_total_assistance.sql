DROP FUNCTION IF EXISTS fn_get_beneficiary_total_assistance;
CREATE FUNCTION fn_get_beneficiary_total_assistance(p_beneficiary_id INT) RETURNS DECIMAL(12,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;

    SELECT COALESCE(SUM(amount_value), 0) INTO v_total
    FROM assistance_provided
    WHERE beneficiary_id = p_beneficiary_id;

    RETURN v_total;
END
