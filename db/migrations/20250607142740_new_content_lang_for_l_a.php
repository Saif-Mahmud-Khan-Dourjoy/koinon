<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewContentLangForLA extends AbstractMigration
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
                'id' => 734,
                'menu_id' => 'lehrauftraege_lehrbeauftragteübersicht',
                'de'=>'<p>Diese Seite bietet Ihnen eine Übersicht Ihrer Lehraufträge über verschiedene Zeiträume hinweg.</p> <p>Je nach Status stehen unterschiedliche Aktionen zur Verfügung. Außerdem können Sie Ihre Profildaten bearbeiten und aktualisieren.</p>',
                'en'=>'<p>This page provides an overview of your teaching assignments across different time periods.</p> <p>Depending on their status, different actions may be available. You can also edit and update your profile information.</p>'
            ]
        ];
        $table = $this->table('lang__content');
        $table->insert($data)->saveData();
    }
}
