<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateProjectstudiesLogs extends AbstractMigration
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
        $table = $this->table("lehre__project_studies_logs");
        $table
            ->addColumn("active", "boolean",  ["default" => true])
            // this one must always be set
            ->addColumn("projectstudy_id", "integer", ["null" => true, "default" => null])
            // this is optional
            ->addColumn("student_id", "integer", ["null" => true, "default" => null])
            ->addColumn("user_id", "integer", ["null" => true, "default" => null])
            ->addColumn("date", "datetime", ["null" => false, "default" => "CURRENT_TIMESTAMP"])
            ->addColumn("action", "string", ["null" => false, "default" => null])
            ->addColumn("text_de", "text", ["null" => true, "default" => null])
            ->addColumn("text_en", "text", ["null" => true, "default" => null])
            ->addColumn("ip", "string", ["null" => false, "default" => null, "limit" => 15])
            ->create();
    }
}
