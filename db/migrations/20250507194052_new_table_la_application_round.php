<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLaApplicationRound extends AbstractMigration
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
        $table = $this->table('lehrauftraege__application__round__new');

        $table
            ->addColumn('active',               'boolean', ['null' => false, 'default' => 1])
            ->addColumn('predefined_semester',             'integer', ['null' => true])
            ->addColumn('application_round_name',          'string',  ['null' => true, 'limit' => 255])
            ->addColumn('abbreviation',                    'string',  ['null' => true, 'limit' => 50])
            ->addColumn('start_date_application_round',    'string',    ['null' => true, 'limit' => 10])
            ->addColumn('deadline_application_round',      'string',    ['null' => true, 'limit' => 10])
            ->create();
    }
}
