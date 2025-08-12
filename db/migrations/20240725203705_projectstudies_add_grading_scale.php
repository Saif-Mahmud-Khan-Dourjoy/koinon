<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesAddGradingScale extends AbstractMigration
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
        $table->addColumn('grading_scale', 'string', ['default' => 'ADPO/APSO - 1,0; 1,3; 1,7; 2,0; 2,3; 2,7; 3,0; 3,3; 3,7; 4,0; 4,3; 4,7; 5,0', 'after' => 'type_deputat'])->update();
        $table = $this->table('lehre__project_studies');
        $table->addColumn('grade_id', 'integer', ['null' => true, 'default' => null, 'after' => 'grade'])->addForeignKey('grade_id', 'grading_sys')->update();
    }
}
