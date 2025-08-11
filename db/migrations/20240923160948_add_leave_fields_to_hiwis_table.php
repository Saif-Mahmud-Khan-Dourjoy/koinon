<?php

use Phinx\Migration\AbstractMigration;

class AddLeaveFieldsToHiwisTable extends AbstractMigration
{
    public function up()
    {
        // Alter the 'hiwis' table
        $table = $this->table('hiwis');

        $table->addColumn('leave_entitlement_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => '0', 'comment' => 'Stores total leave entitlement in hours for the current contract'])
            ->addColumn('leave_taken_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => '0', 'comment' => 'Stores the total leave taken in hours during the current contract'])
            ->addColumn('carryover_hours', 'decimal', ['precision' => 5, 'scale' => 2, 'default' => '0', 'comment' => 'Stores any carryover leave in hours from the previous contract'])
            ->addColumn('leave_expiry_date', 'date', ['null' => true, 'default' => null, 'comment' => 'Stores the expiry date of the carryover leave (1 year after contract end)'])
            ->update();
    }

    public function down()
    {
        // Revert the changes by removing the added columns
        $table = $this->table('hiwis');

        $table->removeColumn('leave_entitlement_hours')
            ->removeColumn('leave_taken_hours')
            ->removeColumn('carryover_hours')
            ->removeColumn('leave_expiry_date')
            ->update();
    }
}
