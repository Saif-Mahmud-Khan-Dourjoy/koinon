<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSourceSchoolGovernance extends AbstractMigration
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
        $table = $this->table('source__school_governance', ['id' => false, 'primary_key' => 'org_num']);

        $table->addColumn('org_num', 'integer', [
            'signed' => false,
            'null' => false
        ])
            ->addColumn('org_id', 'string', [
                'limit' => 7,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('parent_num', 'integer', [
                'signed' => false,
                'null' => false
            ])
            ->addColumn('school_num', 'integer', [
                'signed' => false,
                'null' => false
            ])
            ->addColumn('name_de', 'string', [
                'limit' => 255,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('name_en', 'string', [
                'limit' => 255,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('type_name_de', 'string', [
                'limit' => 127,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('type_name_en', 'string', [
                'limit' => 127,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('type_uid', 'integer', [
                'signed' => false,
                'null' => false
            ])
            ->addColumn('path_de', 'string', [
                'limit' => 511,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('path_en', 'string', [
                'limit' => 511,
                'collation' => 'utf8mb4_unicode_ci',
                'null' => true
            ])
            ->addColumn('valid_from', 'date', [
                'null' => true
            ])
            ->addColumn('valid_to', 'date', [
                'null' => true
            ])
            ->addColumn('active', 'boolean', [
                'default' => 1,
                'null' => false
            ])
            ->create();
    }
}
