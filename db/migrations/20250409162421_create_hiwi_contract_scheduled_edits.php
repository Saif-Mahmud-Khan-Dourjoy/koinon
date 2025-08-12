<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateHiwiContractScheduledEdits extends AbstractMigration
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
    public function change()
    {
        $table = $this->table('hiwis__scheduled_edits');
        $table
            ->addColumn('hiwi_id', 'integer')
            ->addColumn('applied', 'boolean', ['default' => false])
            ->addColumn('effective_date', 'date')
            ->addColumn('fields_to_update', 'json')
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('hiwi_id', 'hiwis', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->create();
    }
}
