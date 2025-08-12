<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSourceSemesterYear extends AbstractMigration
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
        // create the table
        $table = $this->table('source__semester');
        $table->addColumn('key', 'string')
            ->addColumn('name_de', 'string')

            ->addColumn('type', 'string', ['limit' => 50])
            ->addColumn('validFrom', 'string')
            ->addColumn('validUntil', 'string')
            ->addColumn('lecturesFrom', 'string')
            ->addColumn('lecturesUntil', 'string')
            ->addColumn('yearUid', 'string')
            ->create();

        $table = $this->table('source__year');
        $table->addColumn('uid', 'string')
            ->addColumn('name_de', 'string')

            ->addColumn('validFrom', 'string')
            ->addColumn('validUntil', 'string')
            ->create();


    }
}
