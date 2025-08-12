<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddResponsiblePersonToHiwis extends AbstractMigration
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
        $table = $this->table('hiwis');
        $table->addColumn('responsible_person_user_id_2', 'integer', [
            'null' => true,
            'default' => null,
            'comment' => 'ID of the Supervisor 2',
            'after' => 'responsible_person_user_id',
        ])->update();
    }
}
