<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddActionDeToLehrauftragDozentenLogs extends AbstractMigration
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
        $table = $this->table('lehrauftrag__dozenten_logs');
        $table->addColumn('action_de', 'text', [
            'null' => true,
            'after' => 'action' // This places the column after 'action'
        ])
            ->update();
    }
}
