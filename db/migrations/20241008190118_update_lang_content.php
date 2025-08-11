<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateLangContent extends AbstractMigration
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
        $this->execute("
            UPDATE lang__content
            SET menu_id = 'rights_info',
                de = '<h1>Rechte - Information Seite</h1>',
                en = '<h1>Rights - Information Page</h1>'
            WHERE id = 718
        ");

        $this->execute("
            UPDATE lang__content
            SET menu_id = 'rights_info',
                de = '<h4>Ansprechpartner</h4>',
                en = '<h4>Contact Person</h4>'
            WHERE id = 720
        ");
    }
}
