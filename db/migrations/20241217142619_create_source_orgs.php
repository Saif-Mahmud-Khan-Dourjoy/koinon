<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSourceOrgs extends AbstractMigration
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
        $table = $this->table('source__orgs', ['id' => false, 'primary_key' => ['org_num']]);

        $table->addColumn('org_num', 'integer', [
            'signed' => false,
            'null' => false
        ])
            ->addColumn('org_id', 'string', [
                'limit' => 7,
                'null' => true,
                'default' => null
            ])
            ->addColumn('parent_num', 'integer', [
                'signed' => false,
                'null' => false
            ])
            ->addColumn('name_de', 'string', [
                'limit' => 255,
                'null' => true,
                'default' => null
            ])
            ->addColumn('name_en', 'string', [
                'limit' => 255,
                'null' => true,
                'default' => null
            ])
            ->addColumn('type_name_de', 'string', [
                'limit' => 127,
                'null' => true,
                'default' => null
            ])
            ->addColumn('type_name_en', 'string', [
                'limit' => 127,
                'null' => true,
                'default' => null
            ])
            ->addColumn('type_uid', 'integer', [
                'signed' => false,
                'null' => false
            ])
            ->addColumn('group_key', 'string', [
                'limit' => 2,
                'null' => true,
                'default' => null
            ])
            ->addColumn('path_de', 'string', [
                'limit' => 511,
                'null' => true,
                'default' => null
            ])
            ->addColumn('path_en', 'string', [
                'limit' => 511,
                'null' => true,
                'default' => null
            ])
            ->addColumn('valid_from', 'date', [
                'null' => true,
                'default' => null
            ])
            ->addColumn('valid_to', 'date', [
                'null' => true,
                'default' => null
            ]);

        $table->create();
    }
}
