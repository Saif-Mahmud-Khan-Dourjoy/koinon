<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTablesForLA extends AbstractMigration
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
        $table = $this->table('lehrauftraege__new');

        $table
            ->addColumn('status',            'integer', ['null' => false])
            ->addColumn('active',            'integer', ['null' => false, 'default' => 1])
            ->addColumn('round_id',          'integer', ['null' => false])
            ->addColumn('dozent_id',         'integer', ['null' => false])
            ->addColumn('files',             'string',  ['null' => true,  'limit' => 255])
            ->addColumn('la_title',          'string',  ['null' => false, 'limit' => 255])
            ->addColumn('modul_nr',          'string',  ['null' => true, 'limit' => 50])
            ->addColumn('lehrveranstaltung_nr','string', ['null' => false, 'limit' => 50])
            ->addColumn('studiengangs',    'string', ['null' => false, 'limit'=>100])
            ->addColumn('sdgs',               'string', ['null' => false, 'limit'=>50])
            ->addColumn('org_id',            'integer', ['null' => false])
            ->addColumn('course_format',     'integer', ['null' => false])
            ->addColumn('course_type',       'integer', ['null' => false])
            ->addColumn('semester_term',     'string',  ['null' => false, 'limit' => 50])
            ->addColumn('sws',               'string',  ['null' => true,  'limit' => 20])
            ->addColumn('fachsemester',      'integer', ['null' => true])
            ->addColumn('block',             'integer', ['null' => true])
            ->addColumn('approval_reason',   'integer', ['null' => true])
            ->addColumn('la_paid',           'integer', ['null' => true])
            ->addColumn('funding_organization',     'integer', ['null' => false])
            ->addColumn('initiative',               'string',  ['null' => true,  'limit' => 255])
            ->addColumn('kostenstelle',             'integer', ['null' => true])
            ->addColumn('fonds',                    'integer', ['null' => true])
            ->addColumn('hourly_rate',              'integer', ['null' => true])
            ->addColumn('comment',                  'string',  ['null' => true,  'limit' => 1000])
            ->addColumn('expenditure_forecast',     'integer', ['null' => true])
            ->addColumn('extension_active',         'integer', ['null' => false, 'default' => 0])
            ->addColumn('timestamp_files',   'integer', ['null' => true])
            ->addColumn('change_history','string', ['null' => false, 'limit' => 500])
            ->addColumn('applicant',      'integer', ['null' => false])
            ->addForeignKey('applicant', 'user', 'id')
            ->addColumn('isInApplicantSchool', 'boolean', ['default' => false, 'null' => false])
            ->create();
    }

}
