DROP PROCEDURE IF EXISTS sp_allocate_donation;
CREATE PROCEDURE sp_allocate_donation(IN p_donation_id INT)
BEGIN
    DECLARE v_charity_id INT;
    DECLARE v_amount DECIMAL(12,2);
    DECLARE v_per_project DECIMAL(12,2);
    DECLARE v_count INT;

    SELECT charity_id, amount INTO v_charity_id, v_amount
    FROM donations
    WHERE id = p_donation_id AND status = 'completed';

    IF v_charity_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Donation not found or not completed';
    END IF;

    SELECT COUNT(*) INTO v_count
    FROM projects
    WHERE charity_id = v_charity_id AND status = 'active';

    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active projects for allocation';
    END IF;

    SET v_per_project = v_amount / v_count;

    INSERT INTO project_donations (donation_id, project_id, amount_allocated)
    SELECT p_donation_id, id, v_per_project
    FROM projects
    WHERE charity_id = v_charity_id AND status = 'active';
END
