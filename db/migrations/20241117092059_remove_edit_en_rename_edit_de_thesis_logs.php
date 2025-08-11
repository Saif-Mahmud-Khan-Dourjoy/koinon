<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RemoveEditEnRenameEditDeThesisLogs extends AbstractMigration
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
        $table = $this->table('lehre__abschlussarbeiten_logs', [
            'collation' => 'utf8mb4_0900_ai_ci'
        ]);
        $table->removeColumn('edit_en');
        $table->renameColumn('edit_de', 'action_de');
        $table->changeColumn('action_de', 'text', [
            'null' => true,
            'default' => null,
            'collation' => 'utf8mb4_0900_ai_ci',
            'after' => 'action'
        ]);
        $table->update();

    }
}
