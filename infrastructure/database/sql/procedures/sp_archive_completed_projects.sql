DROP PROCEDURE IF EXISTS sp_archive_completed_projects;
CREATE PROCEDURE sp_archive_completed_projects()
BEGIN
    UPDATE projects
    SET status = 'archived'
    WHERE status = 'active'
      AND end_date IS NOT NULL
      AND end_date < CURDATE();
END
