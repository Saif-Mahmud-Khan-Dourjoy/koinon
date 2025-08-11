<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdTableLaConfig extends AbstractMigration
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
        $tableOptions = $this->table('lehrauftraege__config__options__new');

            $rows = [
                ['config' => 'semesterwochen_wise'],
                ['config' => 'semesterwochen_sose'],
            ];
            $tableOptions->insert($rows)->saveData();


        $tableValues = $this->table('lehrauftraege__config__new');

            $tableValues->changeColumn('value_config', 'string', [
                'null'  => false,
                'limit' => 250
            ])->update();
    }
}
