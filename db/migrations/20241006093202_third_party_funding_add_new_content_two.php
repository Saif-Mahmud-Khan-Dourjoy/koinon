<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ThirdPartyFundingAddNewContentTwo extends AbstractMigration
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
    public function up()
    {
        $this->table('lang__content')
            ->insert([
                'id' => 502,
                'menu_id' => 'drittmittelantraege',
                'de' => '<h1>Dritmittel content 502</h1>',
                'en' => '<h1>Dritmittel content 502</h1>'
            ])
            ->saveData();
    }

    public function down()
    {
        $this->execute('DELETE FROM lang__content WHERE id = 502');
    }

}
