<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateEnContent28 extends AbstractMigration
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
                en = '<h2>Export Documents for All Teaching Assignments</h2>'
            WHERE id = 28
        ");
    }
}
