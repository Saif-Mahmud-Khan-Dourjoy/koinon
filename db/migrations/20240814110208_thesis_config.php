<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ThesisConfig extends AbstractMigration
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
        $table = $this->table('lehre__abschlussarbeiten_studiengang');

        $table->addColumn('location', 'string', ['limit' => 2, 'default' => 'BY'])
            ->addColumn('mandatory_expose', 'integer', ['null' => true, 'default' => null])
            ->addColumn('extension_mail', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->update();
    }
}
