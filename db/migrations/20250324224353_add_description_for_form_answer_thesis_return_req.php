<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDescriptionForFormAnswerThesisReturnReq extends AbstractMigration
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
            'id' => 181,
            'menu_id' => 'thesis_grading',
            'de' => '<h1>Abschlussarbeit Rückgabeanträge prüfen</h1>\r\n<p>Hier können Sie den Antrag auf Abschlussarbeit Rückgabe genehmigen oder ablehnen.</p>',
            'en' => '<h1>Thesis Return Request Approval</h1>\r\n<p>Here you can approve or reject a thesis return request.</p>'
        ];

        $table->insert($singleRow)->saveData();
    }
}
