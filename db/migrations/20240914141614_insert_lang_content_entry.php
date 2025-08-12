<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertLangContentEntry extends AbstractMigration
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
        $data = [
            [
                'id' => 717,
                'menu_id' => 'thesis_config',
                'de' => '<p>Die Note wird innerhalb einer Woche in TUMonline eingetragen. Bei administrativen Fragen wenden Sie sich bitte an das Academic Programs Office. </p>',
                'en' => '<p>The grade will be entered in TUMonline within a week. If you have any administrative questions, please contact the Academic Programs Office. </p>',
            ]
        ];

        $table = $this->table('lang__content');
        $table->insert($data)->saveData();
    }
}
