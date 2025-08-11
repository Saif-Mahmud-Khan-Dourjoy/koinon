<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdTableContentForNewEmail extends AbstractMigration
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
                'id' => 733,
                'menu_id' => 'praktikum_admin',
                'de'=>'<p>Wichtiger Hinweis:</p>
                       <p>Die von Ihnen im Online-Formular angegebene Praktikumsbetreuung har an die angegebene E-Mail-Adresse soeben eine E-Mail erhalten.</p> 
                       <p>Die E-Mail enthält die Aufforderung, die von Ihnen angegeben Informationen zum Praktikum zu bestätigen.</p>
                       <p>Nachdem die Daten bestätigt (oder nicht bestätigt) wurden, erhalten Sie eine entsprechende Meldung per E-Mail.</p>
                       <p><strong>Bitte wenden Sie sich an Ihre Praktikumsbetreuung, wenn Sie in den Tagen nachdem Sie das Formular abgeschickt haben, diese Meldung nicht erhalten.</strong></p> 
                       <p>Möglicherweise ist die E-Mail im Spam gelandet oder blockiert worden.</p>',
                'en'=>'<p>Important information:</p>
                      <p>The internship supervisor you indicated on the online-form has just received an email at the email address you provided.</p>
                      <p>The email asks him to confirm the internship information you provided.</p>
                      <p>Once this information has been confirmed (or not confirmed), you will receive a notification via email.</p>
                      <p><strong>Please contact your internhsip supervisor if you do not receive this notification within a few days after submitting your form.</strong>The email may have ended up in the spam folder or been blocked.</p>
                      '
            ]
        ];

        $table = $this->table('lang__content');
        $table->insert($data)->saveData();
    }
}
