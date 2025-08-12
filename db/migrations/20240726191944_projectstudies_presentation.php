<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesPresentation extends AbstractMigration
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
        $table->addColumn('presentation', 'integer', ['default' => '1', 'after' => 'allow_multiple'])->update();
        $table = $this->table('lehre__project_studies');
        $table
            ->addColumn('presentation_grade', 'integer', ['null' => true, 'default' => null, 'after' => 'grade_id'])
            ->addForeignKey('presentation_grade', 'grading_sys')->update();
        $table = $this->table('lehre__project_studies_link');
        $table
            ->addColumn('date_presentation', 'date', ['null' => true, 'default' => null, 'after' => 'date_abgabe'])
            ->addColumn('date_grading', 'date', ['null' => true, 'default' => null, 'after' => 'date_presentation'])->update();
    }
}
