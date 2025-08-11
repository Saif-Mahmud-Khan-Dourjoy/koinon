<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSourceExamTable extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('source__exams');
        $table
            ->addColumn('uid', 'string')
            ->addColumn('organisation_uid', 'string')
            ->addColumn('exam_course_uid', 'string')
            ->addColumn('grading_scale_key', 'string')
            ->addColumn('type_key', 'string')
            ->addColumn('type_title_de', 'string')
            ->addColumn('type_title_en', 'string')
            ->addColumn('mode_key', 'string')
            ->addColumn('mode_title_de', 'string')
            ->addColumn('mode_title_en', 'string')
            ->addColumn('status_key', 'string')
            ->addColumn('status_title_de', 'string')
            ->addColumn('status_title_en', 'string')
            ->addColumn('exam_from', 'datetime')
            ->addColumn('exam_until', 'datetime')
            ->addColumn('registration_from', 'datetime')
            ->addColumn('registration_until', 'datetime')
            ->addColumn('deregistration_until', 'datetime')
            ->addColumn('student_access_flag', 'boolean')
            ->addColumn('grade_access_flag', 'boolean')
            ->addColumn('note_access_flag', 'boolean')
            ->addColumn('number_of_participants', 'integer')
            ->addColumn('max_number_of_participants', 'integer')
            ->addColumn('registration_note_de', 'text')
            ->addColumn('registration_note_en', 'text')
            ->create();
        $table
            ->removeColumn('id')
            ->changePrimaryKey(['uid'])
            ->save();

        $table = $this->table('source__exam_managers');
        $table
            ->addColumn('person_uid', 'string')
            ->addColumn('function_key', 'string')
            ->addColumn('exam_event_uid', 'string')
            ->create();
        $table
            ->removeColumn('id')
            ->changePrimaryKey(['exam_event_uid'])
            ->save();
    }

    public function down(): void {
        $this->table('source__exams')->drop()->save();
        $this->table('source__exam_managers')->drop()->save();
    }
}
