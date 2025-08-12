<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddLangContentToThesisForExposeConfirmationPage extends AbstractMigration
{
    public function up()
    {
        // Data to be inserted
        $data = [
            'id' => '172',
            'menu_id' => 'thesis',
            'de' => '<p>
            In den Studieng&auml;ngen des Mechanical Engineerings ist verpflichtender Bestandteil der Abschlussarbeit die Anfertigung eines Expos&eacute;s im Rahmen des Seminars „Wissenschaftliches Arbeiten“. Hiermit wird best&auml;tigt, dass das Expos&eacute; abgegeben und bestanden wurde.
            Weitere Informationen dazu finden Sie im Wiki <a href="https://collab.dvb.bayern/pages/viewpage.action?pageId=73389669">hier</a>.
            </p>',
            'en' => '<p>
            In the degree programs in Mechanical Engineering, the preparation of an exposé as part of the seminar "Scientific Work" is a mandatory component of the final thesis. This confirms that the exposé has been submitted and passed.
            Further information about this is available in the wiki <a href="https://collab.dvb.bayern/pages/viewpage.action?pageId=73389669">here</a>.
            </p>',
        ];

        // Insert into lang__content table
        $this->table('lang__content')->insert($data)->save();
    }

    public function down()
    {
        // Optionally, you can delete the row if you roll back
        $this->execute("DELETE FROM lang__content WHERE id = '172'");
    }
}
