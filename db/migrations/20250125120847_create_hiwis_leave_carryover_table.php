<?php
use Phinx\Migration\AbstractMigration;

class CreateHiwisLeaveCarryoverTable extends AbstractMigration
{
    public function change()
    {
        // Create the hiwi_leave_carryover table
        $table = $this->table('hiwis__leave__carryover', ['id' => 'id']); // id will auto increment

        $table->addColumn('hiwi_id', 'integer', ['null' => false])
            ->addColumn('transfered_hiwi_id', 'integer', ['null' => true])
            ->addColumn('hiwi_username', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('contract_end_date', 'date', ['null' => false])
            ->addColumn('carryover_leave_hours', 'integer', ['default' => 0, 'null' => false])
            ->addColumn('is_transferred', 'boolean', ['default' => 0, 'null' => false]) // 0 = not transferred, 1 = transferred
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addColumn('updated_at', 'timestamp', [
                'default' => 'CURRENT_TIMESTAMP',
                'update' => 'CURRENT_TIMESTAMP',
                'null' => false
            ])

            // Add indexes
            ->addIndex(['hiwi_id'])
            ->addIndex(['is_transferred'])

            // Create the table
            ->create();
    }
}
