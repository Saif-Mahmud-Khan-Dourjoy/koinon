<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTimeTrackingTables extends AbstractMigration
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
        $table = $this->table('time_tracking_contracts');
        $table
            ->addColumn('active', 'integer', ['default' => 1, 'null' => true])
            ->addColumn('username', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('firstname', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('lastname', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('chair', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('responsible_person_user_id', 'integer', ['null' => true])
            ->addColumn('responsible_person_user_id_2', 'integer', ['null' => true, 'comment' => 'ID of the Supervisor 2'])
            ->addColumn('working_hours', 'integer', ['default' => 0, 'null' => true])
            ->addColumn('associated_project', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('contract_start_date', 'date', ['null' => true])
            ->addColumn('contract_end_date', 'date', ['null' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addColumn('eu_project', 'integer', ['default' => 0])
            ->addColumn('working_day_per_week', 'integer', ['default' => 5])
            ->addColumn('working_days', 'text')
            ->addColumn('state', 'text', ['default' => 'BY'])
            ->addColumn('leave_entitlement_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => 0.00, 'null' => true, 'comment' => 'Stores total leave entitlement in hours for the current contract'])
            ->addColumn('leave_taken_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => 0.00, 'null' => true, 'comment' => 'Stores the total leave taken in hours during the current contract'])
            ->addColumn('carryover_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => 0.00, 'null' => true, 'comment' => 'Stores any carryover leave in hours from the previous contract'])
            ->addColumn('leave_expiry_date', 'date', ['null' => true, 'comment' => 'Stores the expiry date of the carryover leave (1 year after contract end)'])
            ->addColumn('flexible_edit_period_days', 'integer', ['default' => 15, 'comment' => 'Number of days a student assistant can edit past data without approval'])
            ->addColumn('working_on_weekend', 'integer', ['default' => 0, 'comment' => 'Allow working on weekends (0 = no, 1 = yes)'])
            ->addColumn('working_on_public_holidays', 'integer', ['default' => 0, 'comment' => 'Allow working on public holidays (0 = no, 1 = yes)'])
            ->addColumn('working_at_night', 'integer', ['default' => 0, 'comment' => 'Allow working at night (22:00-06:00) (0 = no, 1 = yes)'])
            ->addColumn('extra_hours_allowed', 'integer', ['default' => 0, 'comment' => 'Allow extra working hours (0 = no, 1 = yes)'])
            ->create();

        // Create time_tracking_working_hours table
        $table = $this->table('time_tracking_working_hours');
        $table
            ->addColumn('contract_id', 'integer',['signed' => false])
            ->addColumn('username', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('date', 'date', ['null' => true])
            ->addColumn('working_hour', 'text', ['null' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('contract_id', 'time_tracking_contracts', 'id')
            ->create();

        // Create time_tracking_leave_requests table
        $table = $this->table('time_tracking_leave_requests');
        $table
            ->addColumn('active', 'integer', ['default' => 1])
            ->addColumn('contract_id', 'integer',['signed' => false])
            ->addColumn('username', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('leave_start_date', 'date')
            ->addColumn('leave_end_date', 'date')
            ->addColumn('leave_status', 'integer', ['limit' => \Phinx\Db\Adapter\MysqlAdapter::INT_TINY, 'default' => 0])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime')
            ->addColumn('reason', 'integer')
            ->addColumn('leave_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => 0.00, 'null' => true, 'comment' => 'Number of hours approved for leave per day'])
            ->addForeignKey('contract_id', 'time_tracking_contracts', 'id')
            ->create();

        // Create time_tracking_scheduled_edits table
        $table = $this->table('time_tracking_scheduled_edits', ['id' => false, 'primary_key' => ['id']]);
        $table
            ->addColumn('id', 'integer', ['identity' => true, 'signed' => false])
            ->addColumn('contract_id', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('applied', 'boolean', ['default' => false, 'null' => true])
            ->addColumn('effective_date', 'date', ['null' => true])
            ->addColumn('fields_to_update', 'json', ['null' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'null' => true])
            ->addForeignKey('contract_id', 'time_tracking_contracts', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['contract_id'])
            ->create();

        // Create time_tracking_logs table
        $table = $this->table('time_tracking_logs', ['id' => false, 'primary_key' => ['id']]);
        $table
            ->addColumn('id', 'integer', ['identity' => true, 'signed' => false])
            ->addColumn('contract_id', 'integer', ['signed' => false])
            ->addColumn('edited_by', 'integer')
            ->addColumn('edited_on', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP', 'null' => true])
            ->addColumn('changes', 'json', ['null' => true])
            ->addForeignKey('contract_id', 'time_tracking_contracts', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['contract_id'])
            ->create();

        // Create time_tracking_leave_carryover table
        $table = $this->table('time_tracking_leave_carryover', ['id' => false, 'primary_key' => ['id']]);
        $table
            ->addColumn('id', 'integer', ['identity' => true, 'signed' => false])
            ->addColumn('contract_id', 'integer')
            ->addColumn('transferred_contract_id', 'integer', ['null' => true])
            ->addColumn('username', 'string', ['limit' => 50])
            ->addColumn('contract_end_date', 'date')
            ->addColumn('carryover_leave_hours', 'integer', ['default' => 0])
            ->addColumn('is_transferred', 'boolean', ['default' => false])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['contract_id'])
            ->addIndex(['is_transferred'])
            ->create();
    }

    public function down(): void
    {
        $this->table('time_tracking_leave_carryover')->drop()->save();
        $this->table('time_tracking_logs')->drop()->save();
        $this->table('time_tracking_scheduled_edits')->drop()->save();
        $this->table('time_tracking_leave_requests')->drop()->save();
        $this->table('time_tracking_working_hours')->drop()->save();
        $this->table('time_tracking_contracts')->drop()->save();
    }
}
