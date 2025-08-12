<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class TableForSchool extends AbstractMigration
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
        if (!$this->hasTable('school_mgmt')) {
            $table = $this->table('school_mgmt');
            $table->addColumn('active', 'string', ['default' => '1'])
            ->addColumn('name_stelle', 'string', ['limit' => 255])
            ->addColumn('abbreviation', 'string', ['limit' => 255])
            ->addColumn('org_nr', 'string', ['limit' => 255])
            ->addColumn('org_id', 'string', ['limit' => 255])
            ->addColumn('email', 'string', ['limit' => 255])
            ->create();
        }
    }
}
