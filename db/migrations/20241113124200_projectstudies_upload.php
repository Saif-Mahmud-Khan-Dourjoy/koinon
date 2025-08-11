<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesUpload extends AbstractMigration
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
        $table = $this->table("lehre__project_studies_studiengang");
        $table->addColumn("upload", "boolean", ["default" => false, "after" => "team"])->update();
        $table = $this->table("lehre__project_studies_link");
        $table
            ->addColumn("uploaded_file", "string", ["default" => null, "null" => true, "after" => "date_grading"])
            ->addColumn("upload_final", "boolean", ["default" => false, "null" => false, "after" => "uploaded_file"])
            ->addColumn("last_upload", "date", ["default" => null, "null" => true, "after" => "upload_final"])
            ->addColumn("additional_data_link", "string", ["default" => null, "null" => true, "after" => "last_upload"])
            ->update();
    }
}
