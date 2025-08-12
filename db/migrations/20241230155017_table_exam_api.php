<?php


declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class TableExamApi extends AbstractMigration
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
        $table = $this->table('source__exams_table_uid');
          $table->addColumn('exam_uid', 'string', ['limit' => 255]) // Matches script
            ->addColumn('exam_course_uid', 'string', ['limit' => 255])
            ->addColumn('exam_from', 'datetime')
            ->addColumn('deregistration_until', 'datetime', ['null' => true]) // Nullable
            ->addColumn('exam_mode_key', 'string', ['limit' => 10, 'null' => true]) // Matches optional field
            ->addColumn('exam_mode_title_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('exam_status_key', 'string', ['limit' => 10, 'null' => true])
            ->addColumn('exam_status_title_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('max_number_of_participants', 'integer', ['null' => true])
            ->addColumn('number_of_participants', 'integer', ['null' => true])
            ->addColumn('registration_from', 'datetime', ['null' => true])
            ->addColumn('registration_until', 'datetime', ['null' => true])
            ->addColumn('student_access_flag', 'boolean', ['default' => true]) // Matches script
            ->addIndex(['exam_uid'], ['unique' => true])
            ->create();
    }
} //new



