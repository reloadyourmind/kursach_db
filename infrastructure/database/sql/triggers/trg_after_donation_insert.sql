DROP TRIGGER IF EXISTS trg_after_donation_insert;
CREATE TRIGGER trg_after_donation_insert
AFTER INSERT ON project_donations
FOR EACH ROW
BEGIN
    UPDATE projects
    SET current_budget = current_budget + NEW.amount_allocated
    WHERE id = NEW.project_id;
END
