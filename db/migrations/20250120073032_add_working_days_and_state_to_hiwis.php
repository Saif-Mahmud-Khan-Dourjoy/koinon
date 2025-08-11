<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddWorkingDaysAndStateToHiwis extends AbstractMigration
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
        $table = $this->table('hiwis');

        $table->addColumn('working_days', 'text', [
            'null' => false,
            'after' => 'working_day_per_week',
        ]);

        $table->addColumn('state', 'text', [
            'null' => false,
            'after' => 'working_days',
            'default' => 'BY',
        ]);

        $table->update();
    }
}
