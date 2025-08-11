<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateDeEnContent26 extends AbstractMigration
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
    public function up(): void
    {
        $this->execute("
            UPDATE lang__content 
            SET 
                de = '<h2>Export von Daten für erneuerte und neue Lehraufträge</h2>',
                en = '<h2>Export data for Renewed and New Teaching Assignments</h2>'
            WHERE id = 26
        ");
    }
}
