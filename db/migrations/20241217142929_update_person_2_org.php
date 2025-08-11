<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdatePerson2Org extends AbstractMigration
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
        $table = $this->table('source__person2org');
        $table->addIndex(['personID', 'orgUnitID'], [
            'unique' => true,
            'name' => 'idx_person_org_unique'
        ])->save();

        $this->table('source__person2org')
            ->changeColumn('personID', 'string', ['limit' => 32, 'null' => false, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->update();
    }
}
