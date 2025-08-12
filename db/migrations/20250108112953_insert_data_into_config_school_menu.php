<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertDataIntoConfigSchoolMenu extends AbstractMigration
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
            INSERT INTO config__school_menu (school_id, menu_id)
            SELECT 
                school_mgmt.id AS school_id, 
                config__menu.id AS menu_id
            FROM 
                school_mgmt, 
                config__menu;
        ");
    }
}
