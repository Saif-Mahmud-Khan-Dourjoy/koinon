<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddIdColumnAsPrimaryToConfigMenu extends AbstractMigration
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
        $table = $this->table('config__menu');

        $table->addColumn('id', 'integer', [
            'null' => false,
        ])
        ->update();

        $this->execute('SET @count = 0');
        $this->execute('UPDATE config__menu SET id = @count:= @count + 1');

        $table->changePrimaryKey('id')
        ->update();

        $this->execute('ALTER TABLE config__menu MODIFY id INT AUTO_INCREMENT');
    }
}
