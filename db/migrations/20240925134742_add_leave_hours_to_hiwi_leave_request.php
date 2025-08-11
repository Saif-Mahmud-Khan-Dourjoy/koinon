<?php

use Phinx\Migration\AbstractMigration;

class AddLeaveHoursToHiwiLeaveRequest extends AbstractMigration
{
    public function change()
    {
        // Check if the table exists before altering it
        if ($this->hasTable('hiwis__leave__requests')) {
            $table = $this->table('hiwis__leave__requests');

            // Add the leave_hours column as a DECIMAL type
            $table->addColumn('leave_hours', 'decimal', [
                'precision' => 5,
                'scale' => 2,
                'default' => 0.00,
                'null' => true,
                'comment' => 'Number of hours approved for leave per day'
            ])->update();
        }
    }
}
