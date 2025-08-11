<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateLangContentLehrauftraegeExport extends AbstractMigration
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
                menu_id = 'lehrauftraege_export',
                de = '<h2>Export Verwaltung</h2><p>Mit dem Export übernehmen Sie die rechtliche Verantwortung für den Datenschutz, d.h. für die Kontrolle, wer Zugriff auf das heruntergeladene Dokument hat, und für dessen Löschung gemäß den gesetzlichen Vorschriften.</p>',
                en = '<h2>Export Administration</h2><p>By exporting, you assume legal responsibility for data protection, i.e. for controlling who has access to the downloaded document and for deleting it in accordance with legal requirements.</p>'
            WHERE id = 25
        ");
    }
}
