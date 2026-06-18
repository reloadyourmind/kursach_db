DROP PROCEDURE IF EXISTS sp_add_charity_with_manager;
CREATE PROCEDURE sp_add_charity_with_manager(
    IN p_name VARCHAR(255),
    IN p_reg_number VARCHAR(50),
    IN p_manager_user_id INT
)
BEGIN
    DECLARE v_charity_id INT;
    DECLARE v_user_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_user_exists FROM users WHERE id = p_manager_user_id;

    IF v_user_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Manager user not found';
    END IF;

    START TRANSACTION;

    INSERT INTO charities (name, reg_number, foundation_date, description, contact_info, manager_user_id)
    VALUES (p_name, p_reg_number, CURDATE(), NULL, NULL, p_manager_user_id);

    SET v_charity_id = LAST_INSERT_ID();

    COMMIT;

    SELECT v_charity_id AS charity_id;
END
