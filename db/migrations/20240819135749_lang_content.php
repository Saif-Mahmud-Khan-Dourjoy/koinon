<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LangContent extends AbstractMigration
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
            'id' => 169,
            'menu_id' => 'thesis_grading',
            'de' => '<h2>Die Anmeldung folgender Abschlussarbeit konnte vom zuständigen Prüfungsausschuss nicht genehmigt werden, da die Zulassungsvoraussetzungen nicht erfüllt sind. Bitte wenden Sie sich an die Kontaktperson Ihres Studiengangs.</h2>',
            'en' => '<h2>The registration of the following thesis could not be approved by the responsible examination board, because the admission requirements are not met. Please contact the contact person of your degree </h2>'
        ];
        $table->insert($singleRow)->saveData();


    }
}
