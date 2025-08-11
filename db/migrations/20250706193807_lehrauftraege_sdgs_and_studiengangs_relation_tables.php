<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LehrauftraegeSdgsAndStudiengangsRelationTables extends AbstractMigration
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
        $table = $this->table('lehrauftraege__new');
        if ($table->hasColumn('studiengangs')) {
            $table->removeColumn('studiengangs');
        }

        $table->update();

        $table = $this->table('lehrauftraege__studiengang', ['id' => false, 'primary_key' => ['lehrauftraege_id', 'studiengang_id']]);

        $table->addColumn('lehrauftraege_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('studiengang_id', 'integer', ['null' => false])
            ->addForeignKey('lehrauftraege_id', 'lehrauftraege__new', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->addForeignKey('studiengang_id', 'studiengang', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->create();

    }
}
