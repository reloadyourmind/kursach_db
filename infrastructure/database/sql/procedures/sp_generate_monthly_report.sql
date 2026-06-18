DROP PROCEDURE IF EXISTS sp_generate_monthly_report;
CREATE PROCEDURE sp_generate_monthly_report(IN p_year INT, IN p_month INT)
BEGIN
    SELECT
        c.id AS charity_id,
        c.name AS charity_name,
        COALESCE(SUM(d.amount), 0) AS total_donations,
        COALESCE((
            SELECT SUM(a.amount_value)
            FROM assistance_provided a
            WHERE a.charity_id = c.id
              AND YEAR(a.date_provided) = p_year
              AND MONTH(a.date_provided) = p_month
        ), 0) AS total_assistance
    FROM charities c
    LEFT JOIN donations d ON d.charity_id = c.id
        AND d.status = 'completed'
        AND YEAR(d.donation_date) = p_year
        AND MONTH(d.donation_date) = p_month
    GROUP BY c.id, c.name;
END
