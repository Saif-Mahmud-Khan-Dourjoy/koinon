<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChangeWorkingHoursColumnToDecimal extends AbstractMigration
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
        $table = $this->table('time_tracking_contracts');
        $table->changeColumn('working_hours', 'decimal', [
            'precision' => 3,
            'scale' => 1,
            'null' => false,
            'default' => 0.0,
        ])->update();
    }
}
