<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTableUserSchool extends AbstractMigration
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
        if (!$this->hasTable('user__school')) {
            $table = $this->table('user__school', [
                'id' => true,
            ]);
            $table->addColumn('active', 'integer', ['default' => '1'])
            ->addColumn('user_id', 'integer', ['null' => true])
            ->addColumn('school_id', 'integer', ['null' => true])
            ->create();
        }
    }
}
