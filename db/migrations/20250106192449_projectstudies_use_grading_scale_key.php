<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesUseGradingScaleKey extends AbstractMigration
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
        $table->addColumn("grading_scale_key", "string", ['after' => 'grading_scale'])->update();
        if ($this->isMigratingUp()) {
            $this->query("UPDATE lehre__project_studies_studiengang SET grading_scale_key = (SELECT grading_scale_key FROM grading_sys WHERE grading_scale_name=grading_scale LIMIT 1)");
        }
    }
}
