<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateModuleManagementLangContentToStudyModul extends AbstractMigration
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
            SET menu_id = REPLACE(menu_id, 'module_management', 'study_modul')
            WHERE menu_id LIKE 'module_management%';
        ");

        $this->execute("
            UPDATE lang__content
            SET menu_id = REPLACE(menu_id, 'modulemanagement', 'study_modul')
            WHERE menu_id LIKE 'modulemanagement%';
        ");
    }
}
