<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertEditableTextForMailLd4 extends AbstractMigration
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
        $table = $this->table('lang__content');
        $singleRow = [
            'id' => 211,
            'menu_id' => 'lehrdeputat_antragsrunden',
            'de' => '<h2>Die Antragsrunde für die Lehrdeputate hat begonnen. Sie können hier Ihre Informationen überprüfen.</h2>',
            'en' => '<h2>The application round for Teaching Load has started, you can check here your information.</h2>'
        ];
        $table->insert($singleRow)->saveData();

    }
}
