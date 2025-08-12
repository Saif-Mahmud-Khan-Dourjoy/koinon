<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SourceDegreeProgramsTable extends AbstractMigration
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
        //1st table
        $table = $this->table('source__degree_programmes');
        $table->addColumn('admission_type', 'string', ['limit' => 10])
            ->addColumn('curriculum_uid', 'string', ['limit' => 50])
            ->addColumn('degree_programme_type', 'string', ['limit' => 20]) // SINGLE or COMPOSITE
            ->addColumn('identifier', 'string', ['limit' => 100])
            ->addColumn('intended_degree_key', 'string', ['limit' => 10])
            ->addColumn('intended_degree_name_de', 'string', ['limit' => 255])
            ->addColumn('intended_degree_name_en', 'string', ['limit' => 255])
            ->addColumn('subject_code', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('subject_name_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('subject_name_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('subject_uid', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('partial_degree_programmes', 'json', ['null' => true])
            ->addColumn('studiengang_uid', 'integer', ['limit' => 50])
            ->addIndex(['studiengang_uid'], ['unique' => true])
            ->create();

        //2nd table
        $table = $this->table('source__subjects');
        $table->addColumn('code', 'string', ['limit' => 50])
            ->addColumn('name_de', 'string', ['limit' => 255])
            ->addColumn('name_en', 'string', ['limit' => 255])
            ->addColumn('uid', 'string', ['limit' => 50])
            ->addIndex(['uid'], ['unique' => true])
            ->create();

//        3rd table
        $table = $this->table('source__intended_degrees');
        $table->addColumn('key', 'string', ['limit' => 10])
            ->addColumn('name_de', 'string', ['limit' => 255])
            ->addColumn('name_en', 'string', ['limit' => 255])
            ->addIndex(['key'], ['unique' => true])
            ->create();

    }



}
