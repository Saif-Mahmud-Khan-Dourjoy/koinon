<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChangeKennzahlenInfoLangContent extends AbstractMigration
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
            SET 
                de = '<h1>Kennzahlen</h1><h2><strong>Testbeschreibung</strong></h2><p>Test Text</p>',
                en = '<h1>KPIs</h1><h2><strong>Test Description</strong></h2><p>Test Text</p>'
            WHERE id = 704
        ");
    }
}
