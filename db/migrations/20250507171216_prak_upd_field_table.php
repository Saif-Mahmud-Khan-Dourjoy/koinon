<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class PrakUpdFieldTable extends AbstractMigration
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
         $this->table('internship__fields')
            ->addColumn('field_name_en', 'string', [
                'limit'      => 50,
                'null'       => false,
                'default'    => '',
                'collation'  => 'utf8mb4_0900_ai_ci',
                'encoding'   => 'utf8mb4',
            ])
            ->update();
    }
}
