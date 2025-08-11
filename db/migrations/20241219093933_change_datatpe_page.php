<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChangeDatatpePage extends AbstractMigration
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
        // Modify the 'page' column in the 'modules__module' table
        $table = $this->table('modules__module');
        $table->changeColumn('page', 'string', ['limit' => 255, 'null' => true]) // Set null to true if needed
        ->update();

    }
}
