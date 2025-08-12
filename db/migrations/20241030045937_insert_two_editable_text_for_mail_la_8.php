<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertTwoEditableTextForMailLa8 extends AbstractMigration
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
        $rows = [
            [
                'id' => 58,
                'menu_id' => 'lehrauftraege_mgmt',
                'en' => '<p>This text will appear at the beginning of the email LA-8</p>',
                'de' => '<p>Dieser Text wird am Anfang der E-Mail LA-8 angezeigt</p>'
            ],
            [
                'id' => 59,
                'menu_id' => 'lehrauftraege_mgmt',
                'en' => '<p>This text will appear at the end of the email LA-8</p>',
                'de' => '<p>Dieser Text wird am Ende der E-Mail LA-8 angezeigt</p>'
            ],
        ];

        $this->table('lang__content')->insert($rows)->save();
    }
}
