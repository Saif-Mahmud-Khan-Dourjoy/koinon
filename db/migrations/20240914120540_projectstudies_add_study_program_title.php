<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesAddStudyProgramTitle extends AbstractMigration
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
        $table = $this->table('lehre__project_studies_studiengang');
        $table
            ->addColumn('exam_code', 'string', ['null' => true, 'default' => null, 'after' => 'module', 'limit' => 10])
            ->changeColumn('module', 'string', ['null' => true, 'default' => null, 'limit' => 10])
            ->addColumn('title_de', 'string', ['null' => true, 'limit' => 255, 'after' => "exam_code"])
            ->addColumn('title_en', 'string', ['null' => true, 'limit' => 255, 'after' => "title_de"])
            ->update();
    }
}
