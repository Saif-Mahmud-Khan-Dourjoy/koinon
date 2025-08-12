<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSourceRoleTables extends AbstractMigration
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
        // Create source__role_namespace table
        $this->table('source__role_namespace')
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('value_en', 'string', ['limit' => 255])
            ->addColumn('value_de', 'string', ['limit' => 255])
            ->addIndex(['name'], ['unique' => true]) // Unique constraint on name
            ->create();

        // Create source__role table
        $this->table('source__role')
            ->addColumn('role_namespace_id', 'integer', ['null' => false, 'signed' => false]) // Unsigned integer
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('value_en', 'string', ['limit' => 255])
            ->addColumn('value_de', 'string', ['limit' => 255])
            ->addForeignKey('role_namespace_id', 'source__role_namespace', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ]) // Add foreign key constraint
            ->addIndex(['name'], ['unique' => true]) // Unique constraint on name
            ->create();

        // Create third table
        $this->table('source__role2person')
            ->addColumn('role_id', 'integer', ['null' => false, 'signed' => false]) // Unsigned integer
            ->addColumn('person_uid', 'string', ['limit' => 255])
            ->addForeignKey('role_id', 'source__role', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ]) // Add foreign key constraint
            ->addIndex(['role_id', 'person_uid'], ['unique' => true]) // Unique constraint on role_id and person_uid combination
            ->create();

        $this->table('source__roleperson2org')
            ->addColumn('person_role_id', 'integer', ['null' => false, 'signed' => false]) // Unsigned integer
            ->addColumn('org_id', 'string', ['limit' => 255, 'null' => true]) // Nullable string
            ->addForeignKey('person_role_id', 'source__role2person', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ]) // Add foreign key constraint
            ->addIndex(['person_role_id','org_id'], ['unique' => true])
            ->create();
    }
}
