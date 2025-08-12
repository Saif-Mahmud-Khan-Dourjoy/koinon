<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NormalizeContactSchema extends AbstractMigration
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
        $this->table('staff_role')
        ->addColumn('name', 'string', ['limit' => 255])
        ->create();

        $this->table('staff_role')
        ->insert([
            ['name' => 'Dean'],
            ['name' => 'Dean of Study'],
            ['name' => 'Lehrdeputate'],
            ['name' => 'Lehraufträge - School'],
            ['name' => 'Lehraufträge - Personalabteilung'],
            ['name' => 'Support'],
            ['name' => 'Internship'],
            ['name' => 'Lehrevaluation'],
            ['name' => 'IT - School']
        ])
        ->save();

        $this->table('config__school_staff_role_contact')
        ->addColumn('email', 'string', ['limit' => 255])
        ->addColumn('school_id', 'integer', ['signed' => false])
        ->addColumn('staff_role_id', 'integer', ['signed' => false])
        ->addForeignKey('school_id', 'school_mgmt', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
        ->addForeignKey('staff_role_id', 'staff_role', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
        ->create();
    }
}
