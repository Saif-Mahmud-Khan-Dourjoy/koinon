<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddImportContentToLangContentTable extends AbstractMigration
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
    public function up(): void
    {
        $data = [
            [
                'id' => 3008,
                'menu_id' => 'lehrdeputat_import',
                'de' => '<h1>Import Lehrverpflichtungen per Excel-Datei</h1>
                <p>Auf dieser Seite können Sie SWS-Daten pro Semester in Koinon importieren. Der Prozess besteht aus zwei Schritten:<br>(1) ein Abgleichstool zur Vorbereitung, und<br>(2) ein strukturierter Import in das System.</p>',
                'en' => '<h1>Import Teaching Obligations via Excel File</h1>
                <p>This page allows you to import SWS data per semester into Koinon. The process consists of two steps:<br>(1) a preprocessing tool to identify entries, and <br>(2) a structured final import into the system.</p>'
            ]
            ];
        $table = $this->table('lang__content');
        $table->insert($data);
        $table->save();
    }
}
