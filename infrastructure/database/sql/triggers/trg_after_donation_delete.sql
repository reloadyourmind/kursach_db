DROP TRIGGER IF EXISTS trg_after_donation_delete;
CREATE TRIGGER trg_after_donation_delete
AFTER DELETE ON project_donations
FOR EACH ROW
BEGIN
    UPDATE projects
    SET current_budget = GREATEST(0, current_budget - OLD.amount_allocated)
    WHERE id = OLD.project_id;
END
