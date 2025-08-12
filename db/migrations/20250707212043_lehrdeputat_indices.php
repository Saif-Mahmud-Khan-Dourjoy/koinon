<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LehrdeputatIndices extends AbstractMigration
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
        $this->table('source__course_lectureship_data')
            ->addIndex(['person_uid'])
            ->addIndex(['course_uid'])
            ->addIndex(['group_uid'])
            ->addIndex(['function_key'])
            ->addIndex(['lectureship_type'])
            ->update();
        $this->table('source__course_lehrveranstaltungen')
            ->addIndex(['course_uid'])
            ->addIndex(['organisation_uid'])
            ->addIndex(['course_type_key'])
            ->update();
        $this->table('source__course_group')
            ->addIndex(['course_uid'])
            ->update();
        $this->table('source__persons')
            ->addIndex(['personID'])
            ->addIndex(['tumID'])
            ->update();
        $this->table('source__person2org')
            ->addIndex(['personID'])
            ->addIndex(['orgUnitID'])
            ->update();
        $this->table('source__orgs')
            ->addIndex(['org_num'])
            ->update();
        $this->table('lehrstuhl')
            ->addIndex('tumonline_orgid')
            ->addIndex('lrz')
            ->update();
        $this->table('lv_category')
            ->addIndex(['tumonline_short'])
            ->update();
        $this->table('user')
            ->addIndex(['username'])
            ->update();
        $this->table('lehrdeputat__user')
            ->addIndex(['user_id'])
            ->addIndex(['round_id'])
            ->addIndex(['lehrstuhl_id'])
            ->addIndex(['amtsbezeichnung_id'])
            ->update();
        $this->table('lehrdeputat__veranstaltungen')
            ->addIndex(['lvnr'])
            ->addIndex(['lehrstuhl_id'])
            ->addIndex(['round_id'])
            ->update();
        $this->table('lehrdeputat__lv_user')
            ->addIndex(['user_id'])
            ->addIndex(['lv_id'])
            ->update();
    }
}
