DROP PROCEDURE IF EXISTS sp_transfer_project_funds;
CREATE PROCEDURE sp_transfer_project_funds(
    IN p_from_project_id INT,
    IN p_to_project_id INT,
    IN p_amount DECIMAL(12,2)
)
BEGIN
    DECLARE v_from_budget DECIMAL(12,2);

    IF p_amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transfer amount must be positive';
    END IF;

    SELECT current_budget INTO v_from_budget
    FROM projects
    WHERE id = p_from_project_id
    FOR UPDATE;

    IF v_from_budget IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Source project not found';
    END IF;

    IF v_from_budget < p_amount THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient project balance';
    END IF;

    UPDATE projects SET current_budget = current_budget - p_amount WHERE id = p_from_project_id;
    UPDATE projects SET current_budget = current_budget + p_amount WHERE id = p_to_project_id;
END
