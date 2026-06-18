-- Master install script for charity DB routines (MariaDB CLI).
-- Usage: mariadb -u charity_user -p charity_db < infrastructure/database/sql/install.sql

SOURCE infrastructure/database/sql/functions/fn_calc_administrative_costs.sql;
SOURCE infrastructure/database/sql/functions/fn_get_active_volunteers_count.sql;
SOURCE infrastructure/database/sql/functions/fn_get_beneficiary_total_assistance.sql;
SOURCE infrastructure/database/sql/functions/fn_get_donor_tier.sql;
SOURCE infrastructure/database/sql/functions/fn_get_project_completion_pct.sql;
SOURCE infrastructure/database/sql/functions/fn_get_total_donations.sql;
SOURCE infrastructure/database/sql/functions/fn_is_project_active.sql;

SOURCE infrastructure/database/sql/procedures/sp_add_charity_with_manager.sql;
SOURCE infrastructure/database/sql/procedures/sp_allocate_donation.sql;
SOURCE infrastructure/database/sql/procedures/sp_archive_completed_projects.sql;
SOURCE infrastructure/database/sql/procedures/sp_create_db_backup.sql;
SOURCE infrastructure/database/sql/procedures/sp_generate_monthly_report.sql;
SOURCE infrastructure/database/sql/procedures/sp_restore_database_log.sql;
SOURCE infrastructure/database/sql/procedures/sp_transfer_project_funds.sql;

SOURCE infrastructure/database/sql/triggers/trg_after_charity_update.sql;
SOURCE infrastructure/database/sql/triggers/trg_after_donation_delete.sql;
SOURCE infrastructure/database/sql/triggers/trg_after_donation_insert.sql;
SOURCE infrastructure/database/sql/triggers/trg_after_user_role_change.sql;
SOURCE infrastructure/database/sql/triggers/trg_after_volunteer_assignment.sql;
SOURCE infrastructure/database/sql/triggers/trg_before_assistance_insert.sql;
SOURCE infrastructure/database/sql/triggers/trg_before_project_insert.sql;
