<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class FixCourseGroupsTable extends AbstractMigration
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
        if ($this->isMigratingUp()) {
            //$this->table('source__course_groups_service')->drop()->update();
        }
        $this->table('source__course_group', ['id' => false, 'primary_key' => 'uid'])
            ->addColumn('uid', 'string', ['null' => false])
            ->addColumn('course_uid', 'integer')
            ->addColumn('name_de', 'string', ['null' => true, 'default' => null])
            ->addColumn('name_en', 'string', ['null' => true, 'default' => null])
            ->addColumn('standard_group', 'boolean')
            ->addColumn('blockveranstaltung', 'boolean')
            ->addColumn('registered_students', 'integer')
            ->addForeignKey('course_uid', 'source__course_lehrveranstaltungen', 'course_uid', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }
}
