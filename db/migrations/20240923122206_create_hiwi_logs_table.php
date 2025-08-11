<?php
use Phinx\Migration\AbstractMigration;

class CreateHiwiLogsTable extends AbstractMigration
{
    public function change()
    {
        // Create the table
        $table = $this->table('hiwis__logs');

        // Add columns
        $table->addColumn('hiwi_id', 'integer', ['null' => false])
            ->addColumn('edited_by', 'integer', ['null' => false]) // Assuming edited_by refers to a user ID or similar
            ->addColumn('edited_on', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addColumn('changes', 'json', ['null' => true]) // JSON field to store the changes

            // Add the foreign key for 'hiwi_id' referencing 'hiwi' table
            ->addForeignKey('hiwi_id', 'hiwis', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])

            // Add the primary key
            ->addIndex(['id'], ['unique' => true])

            // Create the table
            ->create();
    }
}
