<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLecturerTeachingContext extends AbstractMigration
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
        $table = $this->table('lehrauftraege__lecturer__teaching__context');

        $table
            ->addColumn('dozent_id',                'integer', ['null' => true, 'signed' => false])
            ->addForeignKey('dozent_id',                'lehrauftraege__dozent__new', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
            ])
            ->addColumn('semester_id',                  'integer',  ['null' => true])
            ->addForeignKey('semester_id',                  'semester', 'semesterid', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
            ])
            ->addColumn('sws_additional_bavaria',       'integer', ['null' => true, 'signed' => true])
            ->addColumn('public_sector_status',         'tinyinteger', ['null' => false])
            ->addColumn('employment_institution',       'text', ['null' => true])
            ->addColumn('is_workload_adjusted',         'tinyinteger', ['null' => true])
            ->addColumn('workload_amount',              'integer', ['null' => true])
            ->addColumn('created_at',                   'datetime', ['null' => true])
            ->addColumn('updated_at',                   'datetime', ['null' => true])
            ->create();
    }
}
