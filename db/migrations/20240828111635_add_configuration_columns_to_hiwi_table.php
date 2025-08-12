<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddConfigurationColumnsToHiwiTable extends AbstractMigration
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
        $table->addColumn('eu_project', 'integer', ['null' => false, 'default' => 0])
            ->addColumn('working_day_per_week', 'integer', ['null' => false, 'default' => 5])
            ->update();
    }
}
