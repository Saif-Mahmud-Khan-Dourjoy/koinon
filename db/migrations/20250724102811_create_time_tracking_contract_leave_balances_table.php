<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTimeTrackingContractLeaveBalancesTable extends AbstractMigration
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
    public function change()
    {
        if ($this->hasTable('time_tracking_contract_leave_balances')) {
            $this->table('time_tracking_contract_leave_balances')->drop()->save();
        }

        // Create the table
        $table = $this->table('time_tracking_contract_leave_balances', [
            'id' => false,
            'primary_key' => ['id'],
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_0900_ai_ci',
            'charset' => 'utf8mb4'
        ]);

        $table
            ->addColumn('id', 'integer', [
                'identity' => true,
                'signed' => false,
                'null' => false
            ])
            ->addColumn('username', 'string', [
                'limit' => 50,
                'null' => false,
                'collation' => 'utf8mb4_unicode_ci'
            ])
            ->addColumn('year', 'year', [
                'null' => false
            ])
            ->addColumn('entitled_days', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'null' => true,
                'default' => '0.00',
                'comment' => 'Total entitled leave for the year'
            ])
            ->addColumn('carryover_days', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'null' => true,
                'default' => '0.00',
                'comment' => 'Carried over from previous year'
            ])
            ->addColumn('adjustment_days', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'null' => true,
                'default' => '0.00',
                'comment' => 'Manual adjustments by supervisor'
            ])
            ->addColumn('used_days', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'null' => true,
                'default' => '0.00',
                'comment' => 'Leave taken during the year'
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
            ->addIndex(['username', 'year'], [
                'unique' => true,
                'name' => 'unique_user_year'
            ])
            ->addIndex(['username'], ['name' => 'idx_username'])
            ->addIndex(['year'], ['name' => 'idx_year'])
            ->create();

        $this->execute("
            ALTER TABLE `time_tracking_contract_leave_balances` 
            ADD COLUMN `available_days` decimal(5,2) GENERATED ALWAYS AS ((((`entitled_days` + `carryover_days`) + `adjustment_days`) - `used_days`)) STORED
        ");
    }

    /**
     * Rollback method for the migration
     */
    public function down()
    {
        $this->table('time_tracking_contract_leave_balances')->drop()->save();
    }
}
