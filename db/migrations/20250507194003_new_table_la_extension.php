<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLaExtension extends AbstractMigration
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
        $table = $this->table('lehrauftraege__extension__new');

        $table
            ->addColumn('status',               'integer', ['null' => false])
            ->addColumn('active',               'boolean', ['null' => false, 'default' => 1])
            ->addColumn('round_id',             'integer', ['null' => false])
            ->addColumn('la_id',                'integer', ['null' => false])
            ->addColumn('files',                'string',  ['null' => true,  'limit' => 255])
            ->addColumn('la_title',             'string',  ['null' => false, 'limit' => 255])
            ->addColumn('modul_nr',             'integer', ['null' => false])
            ->addColumn('lehrveranstaltung_nr', 'integer', ['null' => false])
            ->addColumn('studiengang_id',       'integer', ['null' => false])
            ->addColumn('sdg',                  'integer', ['null' => false])
            ->addColumn('org_id',               'integer', ['null' => false])
            ->addColumn('course_format',        'integer', ['null' => false])
            ->addColumn('course_type',          'integer', ['null' => false])
            ->addColumn('semester',             'string',  ['null' => false, 'limit' => 50])
            ->addColumn('sws',                  'integer', ['null' => true])
            ->addColumn('fachsemester',         'integer', ['null' => true])
            ->addColumn('block',                'integer', ['null' => true])
            ->addColumn('approval_reason',      'integer', ['null' => true])
            ->addColumn('la_paid',      'integer', ['null' => true])
            ->addColumn('funding_organization',     'integer', ['null' => false])
            ->addColumn('initiative',              'string',  ['null' => true,  'limit' => 255])
            ->addColumn('kostenstelle',            'integer', ['null' => true])
            ->addColumn('fonds',                   'integer', ['null' => true])
            ->addColumn('hourly_rate',             'integer', ['null' => true])
            ->addColumn('nonstandard_rate_reason', 'string',  ['null' => true,  'limit' => 255])
            ->addColumn('teilnehmer',      'integer', ['null' => true])
            ->addColumn('prueffaelle',      'integer', ['null' => true])
            ->addColumn('timestamp_files',      'integer', ['null' => true])
            ->addColumn('applicant',      'integer', ['null' => false])
            ->addColumn('change_history','string', ['null' => false, 'limit' => 500])
            ->addForeignKey('applicant', 'user', 'id')
            ->create();
    }
}
