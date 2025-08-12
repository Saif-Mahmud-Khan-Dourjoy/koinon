<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class MigrateHiwiDataToTimeTracking extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function up(): void
    {
        $this->execute("
            INSERT INTO time_tracking_contracts (
                id, active, username, firstname, lastname, email, chair,
                responsible_person_user_id, responsible_person_user_id_2,
                working_hours, associated_project, contract_start_date, contract_end_date,
                created_at, updated_at, eu_project, working_day_per_week, working_days,
                state, leave_entitlement_hours, leave_taken_hours, carryover_hours,
                leave_expiry_date, flexible_edit_period_days, working_on_weekend,
                working_on_public_holidays, working_at_night, extra_hours_allowed
            )
            SELECT 
                id, active, hiwi_username, firstname, lastname, email, chair,
                responsible_person_user_id, responsible_person_user_id_2,
                working_hours, associated_project, contract_start_date, contract_end_date,
                created_at, updated_at, eu_project, working_day_per_week, working_days,
                state, leave_entitlement_hours, leave_taken_hours, carryover_hours,
                leave_expiry_date, flexible_edit_period_days, working_on_weekend,
                working_on_public_holidays, working_at_night, extra_hours_allowed
            FROM hiwis
        ");

        // Migrate hiwis__working_hours to time_tracking_working_hours
        $this->execute("
            INSERT INTO time_tracking_working_hours (
                id, contract_id, username, date, working_hour, created_at, updated_at
            )
            SELECT 
                id, hiwi_id, hiwi_username, date, working_hour, created_at, updated_at
            FROM hiwis__working_hours
        ");

        // Migrate hiwis__leave__requests to time_tracking_leave_requests
        $this->execute("
            INSERT INTO time_tracking_leave_requests (
                id, active, contract_id, username, leave_start_date, leave_end_date,
                leave_status, created_at, updated_at, reason, leave_hours
            )
            SELECT 
                id, active, hiwi_id, hiwi_username, leave_start_date, leave_end_date,
                leave_status, created_at, updated_at, reason, leave_hours
            FROM hiwis__leave__requests
        ");

        // Migrate hiwis__scheduled_edits to time_tracking_scheduled_edits
        $this->execute("
            INSERT INTO time_tracking_scheduled_edits (
                id, contract_id, applied, effective_date, fields_to_update, created_at
            )
            SELECT 
                id, hiwi_id, applied, effective_date, fields_to_update, created_at
            FROM hiwis__scheduled_edits
        ");

        // Migrate hiwis__logs to time_tracking_logs
        $this->execute("
            INSERT INTO time_tracking_logs (
                id, contract_id, edited_by, edited_on, changes
            )
            SELECT 
                id, hiwi_id, edited_by, edited_on, changes
            FROM hiwis__logs
        ");

        // Migrate hiwis__leave__carryover to time_tracking_leave_carryover
        $this->execute("
            INSERT INTO time_tracking_leave_carryover (
                id, contract_id, transferred_contract_id, username, contract_end_date,
                carryover_leave_hours, is_transferred, created_at, updated_at
            )
            SELECT 
                id, hiwi_id, transfered_hiwi_id, hiwi_username, contract_end_date,
                carryover_leave_hours, is_transferred, created_at, updated_at
            FROM hiwis__leave__carryover
        ");
    }

    public function down(): void
    {
        // Clear migrated data
        $this->execute("DELETE FROM time_tracking_leave_carryover");
        $this->execute("DELETE FROM time_tracking_logs");
        $this->execute("DELETE FROM time_tracking_scheduled_edits");
        $this->execute("DELETE FROM time_tracking_leave_requests");
        $this->execute("DELETE FROM time_tracking_working_hours");
        $this->execute("DELETE FROM time_tracking_contracts");
    }
}
