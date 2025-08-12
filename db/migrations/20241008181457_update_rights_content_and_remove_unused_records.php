<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateRightsContentAndRemoveUnusedRecords extends AbstractMigration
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
            SET menu_id = 'rights_info', de = '<h1>Rechte - Information Seite</h1>', en = '<h1>Rights - Information page</h1>'
            WHERE id = 718
        ");

        $this->execute("
            UPDATE lang__content
            SET menu_id = 'rights_management', de = '<h1>Verwaltung</h1><p>Das School Office kann diesen Prozess mithilfe der folgenden Seiten und Tools auf dieser Seite verwalten.</p>', en = '<h1>Management</h1><p>The School Office can manage this process using the following pages and tools on this page.</p>'
            WHERE id = 719
        ");

        $this->execute("
            UPDATE lang__content
            SET menu_id = 'rights_mgmt', de = '<h1>Konfiguration</h1>', en = '<h1>Configuration</h1>'
            WHERE id = 117
        ");

        $this->execute("
            UPDATE lang__content
            SET menu_id = 'rights_info', de = '<h1>Ansprechpartner</h1>', en = '<h1>Contact Person</h1>'
            WHERE id = 720
        ");

        $this->execute("DELETE FROM lang__content WHERE id IN (721, 722)");
    }
}
