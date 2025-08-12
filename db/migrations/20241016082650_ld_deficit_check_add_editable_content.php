<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LdDeficitCheckAddEditableContent extends AbstractMigration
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
        $row = [
            'id' => 210,
            'menu_id' => 'deputat_mgmt_deficit',
            'de' => '<p>Wählen Sie Anfangs- und Endsemester, um Defizite zu überprüfen.</p>',
            'en' => '<p>Select begin and end semester to check deficit</p>'
        ];

        $this->table('lang__content')->insert($row)->save();
    }
}
