<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOrganisationPersons extends AbstractMigration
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
        $table = $this->table('source__organisation_persons', ['id' => false]);
        $table->addColumn('personID', 'string', ['limit' => 32, 'null' => false, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('orgUnitID', 'integer', ['null' => false]);
        $table->addIndex(['personID', 'orgUnitID'], [
            'unique' => true,
            'name' => 'idx_person_org_unique'
        ]);
        $table->create();
    }
}
