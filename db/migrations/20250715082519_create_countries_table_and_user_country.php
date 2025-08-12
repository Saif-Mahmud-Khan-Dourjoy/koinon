<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCountriesTableAndUserCountry extends AbstractMigration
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
        $this->table('source__country', ['id' => false, 'primary_key' => ['ccn3']])
            ->addColumn('ccn3', 'string', ['limit' => 3,'null' => false])
            ->addColumn('phone_code', 'string', ['null' => true])
            ->addColumn('name_en', 'string')
            ->addColumn('name_ge', 'string', ['null' => true])
            ->addColumn('flag_svg', 'string', ['null' => true])
            ->create();

        // Create lehrauftraege__dozent__country table
        $this->table('lehrauftraege__dozent__country', ['id' => false])
            ->addColumn('dozent_id', 'integer', ['signed' => false])
            ->addColumn('country_ccn3', 'string', ['limit' => 3])
            ->addColumn('relation_id', 'enum', [
                'values' => ['F', 'C', 'P', 'R'],
                'comment' => 'F - former, C - current, P - phone, R - residence'
            ])
            ->addForeignKey('country_ccn3', 'source__country', 'ccn3', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->addForeignKey('dozent_id', 'lehrauftraege__dozent__new', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->create();
    }
}