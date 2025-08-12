<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesAddExternalUniversity extends AbstractMigration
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

        $table = $this->table('lehre__project_studies_link');
        $table
            ->addColumn('ext_uni', 'boolean', ['default' => 0, 'after' => 'company_type'])
            ->addColumn('ext_uni_name', 'string', ['null' => true, 'default' => null, 'after' => 'ext_uni'])
            ->addColumn('ext_uni_sup_name', 'string', ['null' => true, 'default' => null, 'after' => 'ext_uni_name'])
            ->addColumn('ext_uni_sup_mail', 'string', ['null' => true, 'default' => null, 'after' => 'ext_uni_sup_name'])
            ->update();
    }
}
