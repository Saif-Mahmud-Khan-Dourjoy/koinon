<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTimeTrackingLeaveCarryoverTable extends AbstractMigration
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
    public function change(): void
    {
        // Drop table if it exists
        if ($this->hasTable('time_tracking_leave_carryover')) {
            $this->table('time_tracking_leave_carryover')->drop()->save();
        }

        // Create the table
        $table = $this->table('time_tracking_leave_carryover', [
            'id' => false,
            'primary_key' => ['id'],
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'charset' => 'utf8mb4'
        ]);

        $table
            ->addColumn('id', 'integer', [
                'identity' => true,
                'signed' => false,
                'null' => false
            ])
            ->addColumn('transferred_leave_balance_id', 'integer', [
                'null' => true,
                'default' => null
            ])
            ->addColumn('username', 'string', [
                'limit' => 50,
                'null' => true,
                'default' => null,
                'collation' => 'utf8mb4_unicode_ci'
            ])
            ->addColumn('from_year', 'year', [
                'null' => false
            ])
            ->addColumn('to_year', 'year', [
                'null' => true
            ])
            ->addColumn('leave_expiry_date', 'date', [
                'null' => true,
                'default' => null
            ])
            ->addColumn('carryover_days', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'null' => true,
                'default' => '0.00'
            ])
            ->addColumn('is_transferred', 'boolean', [
                'null' => true,
                'default' => 0
            ])
            ->addColumn('created_at', 'timestamp', [
                'null' => true,
                'default' => 'CURRENT_TIMESTAMP'
            ])
            ->addColumn('updated_at', 'timestamp', [
                'null' => true,
                'default' => 'CURRENT_TIMESTAMP',
                'update' => 'CURRENT_TIMESTAMP'
            ])
            ->addIndex(['username'], ['name' => 'username'])
            ->addIndex(['from_year'], ['name' => 'from_year'])
            ->addIndex(['is_transferred'], ['name' => 'is_transferred'])
            ->create();
    }
}
