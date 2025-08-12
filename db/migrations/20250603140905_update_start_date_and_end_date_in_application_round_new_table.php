<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateStartDateAndEndDateInApplicationRoundNewTable extends AbstractMigration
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
        $this->table('lehrauftraege__application__round__new')
            ->changeColumn('start_date_application_round', 'date', ['null' => true, 'default' => null])  // Update the column number of student
            ->changeColumn('deadline_application_round',   'date', ['null' => true, 'default' => null])  // Update the column number of student
            ->update();
    }
}
