<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ProjectstudiesExpose extends AbstractMigration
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
        $table = $this->table('lehre__project_studies_link');
        $table->addColumn('expose_done', 'boolean', ['default' => false, 'null' => false, 'after' => 'additional_data_link'])->update();

        $table = $this->table('lehre__project_studies_studiengang');
        $table->addColumn('expose_required', 'boolean', ['default' => false, 'null' => false, 'after' => 'meldung'])->update();

        $table = $this->table("lang__content");
        if ($this->isMigratingUp()) {
            $table->insert([[
                'id' => 173,
                'menu_id' => 'lehre_projectstudies',
                'de' => '<p>In den Studieng&auml;ngen des Mechanical Engineerings ist verpflichtender Bestandteil der Projektarbeit die Anfertigung eines Expos&eacute;s im Rahmen des Seminars „Wissenschaftliches Arbeiten“. Hiermit wird best&auml;tigt, dass das Expos&eacute; abgegeben und bestanden wurde. Weitere Informationen dazu finden Sie im Wiki <a href="https://collab.dvb.bayern/pages/viewpage.action?pageId=73389669">hier</a>.</p>',
                'en' => '<p>In the degree programs in Mechanical Engineering, the preparation of an exposé as part of the seminar "Scientific Work" is a mandatory component of a project study. This confirms that the exposé has been submitted and passed. Further information about this is available in the wiki <a href="https://collab.dvb.bayern/pages/viewpage.action?pageId=73389669">here</a>.</p>'
            ]])->update();
        } else {
            $this->execute("DELETE FROM lang__content WHERE id = 173");
        }
    }
}
