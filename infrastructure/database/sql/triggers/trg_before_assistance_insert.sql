DROP TRIGGER IF EXISTS trg_before_assistance_insert;
CREATE TRIGGER trg_before_assistance_insert
BEFORE INSERT ON assistance_provided
FOR EACH ROW
BEGIN
    DECLARE v_balance DECIMAL(12,2) DEFAULT 0;

    IF NEW.assistance_type = 'financial' THEN
        SELECT COALESCE(SUM(d.amount), 0) INTO v_balance
        FROM donations d
        WHERE d.charity_id = NEW.charity_id AND d.status = 'completed';

        SELECT v_balance - COALESCE(SUM(a.amount_value), 0) INTO v_balance
        FROM assistance_provided a
        WHERE a.charity_id = NEW.charity_id AND a.assistance_type = 'financial';

        IF NEW.amount_value > v_balance THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient charity funds';
        END IF;
    END IF;
END
