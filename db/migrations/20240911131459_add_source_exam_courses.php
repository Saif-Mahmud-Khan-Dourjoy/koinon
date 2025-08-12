<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSourceExamCourses extends AbstractMigration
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
        $table = $this->table('source__exam_courses');
        $table
            ->addColumn('title_de', 'string', ['null' => false])
            ->addColumn('title_en', 'string', ['null' => false])
            ->addColumn('semester_key', 'string', ['null' => false])
            ->addColumn('exam_course_type_key', 'string', ['null' => false])
            ->addColumn('organisation_uid', 'string', ['null' => false])
            ->addColumn('semester_hours', 'integer', ['null' => false])
            ->addColumn('exam_code', 'string', ['null' => true, 'default' => null])
            ->addColumn('credits', 'integer', ['null' => true, 'default' => null])
            ->addColumn('course_identity_code_uid', 'string', ['null' => true, 'default' => null])
            ->create();
        $table
            ->renameColumn('id', 'uid')
            ->changeColumn('uid', 'string', ['null' => false])
            ->update();
    }
}
