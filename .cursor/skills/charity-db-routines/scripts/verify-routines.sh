#!/usr/bin/env bash
# Verifies exactly 7 triggers, 7 procedures, 7 functions exist in charity_db.
set -euo pipefail

DB_CONTAINER="${DB_CONTAINER:-kursach-database-1}"
DB_USER="${DB_USER:-charity_user}"
DB_PASS="${DB_PASS:-secret}"
DB_NAME="${DB_NAME:-charity_db}"

EXPECTED_TRIGGERS=(
  trg_after_donation_insert
  trg_after_donation_delete
  trg_before_project_insert
  trg_after_charity_update
  trg_before_assistance_insert
  trg_after_volunteer_assignment
  trg_after_user_role_change
)

EXPECTED_PROCEDURES=(
  sp_create_db_backup
  sp_generate_monthly_report
  sp_allocate_donation
  sp_archive_completed_projects
  sp_add_charity_with_manager
  sp_transfer_project_funds
  sp_restore_database_log
)

EXPECTED_FUNCTIONS=(
  fn_get_total_donations
  fn_get_project_completion_pct
  fn_get_active_volunteers_count
  fn_calc_administrative_costs
  fn_get_donor_tier
  fn_get_beneficiary_total_assistance
  fn_is_project_active
)

query() {
  docker exec "$DB_CONTAINER" mariadb -u "$DB_USER" -p"$DB_PASS" -N -e "$1" "$DB_NAME" 2>/dev/null
}

check_group() {
  local label="$1"
  local sql="$2"
  shift 2
  local expected=("$@")
  local found
  found=$(query "$sql" | sort)
  local expected_sorted
  expected_sorted=$(printf '%s\n' "${expected[@]}" | sort)

  echo "=== $label ==="
  echo "Expected: ${#expected[@]}"
  echo "Found:    $(echo "$found" | grep -c . || true)"

  local missing extra
  missing=$(comm -23 <(echo "$expected_sorted") <(echo "$found") || true)
  extra=$(comm -13 <(echo "$expected_sorted") <(echo "$found") || true)

  if [ -n "$missing" ]; then
    echo "MISSING:"
    echo "$missing" | sed 's/^/  - /'
  fi
  if [ -n "$extra" ]; then
    echo "EXTRA (not in spec):"
    echo "$extra" | sed 's/^/  - /'
  fi
  if [ -z "$missing" ] && [ -z "$extra" ] && [ "$(echo "$found" | grep -c . || true)" -eq "${#expected[@]}" ]; then
    echo "OK"
    return 0
  fi
  return 1
}

status=0
check_group "Triggers" "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()" "${EXPECTED_TRIGGERS[@]}" || status=1
check_group "Procedures" "SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'" "${EXPECTED_PROCEDURES[@]}" || status=1
check_group "Functions" "SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'FUNCTION'" "${EXPECTED_FUNCTIONS[@]}" || status=1

exit $status
