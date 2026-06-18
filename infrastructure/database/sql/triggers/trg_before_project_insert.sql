DROP TRIGGER IF EXISTS trg_before_project_insert;
CREATE TRIGGER trg_before_project_insert
BEFORE INSERT ON projects
FOR EACH ROW
BEGIN
    IF NEW.end_date IS NOT NULL AND NEW.start_date >= NEW.end_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'start_date must be before end_date';
    END IF;
END
