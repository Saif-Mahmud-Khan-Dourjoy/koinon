<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddModuleColumnsToLehrstuhlTable extends AbstractMigration
{
    public function up()
    {
        // Define the table
        $table = $this->table('lehrstuhl');

        // Add multiple columns as booleans with default 0
        $columns = [
            'praktikum',
            'modulemanagement',
            'masterbi',
            'project_studies',
            'projectstudiesoffer',
            'rights',
            'awards',
            'lehrauftraege',
            'evaluation',
            'thesis',
            'thesisoffer',
            'hiwis',
            'rotationlists'
        ];

        foreach ($columns as $column) {
            $table->addColumn($column, 'integer', ['default' => 0, 'null' => false]);
        }

        $table->update();
    }

    public function down()
    {
        // Revert the changes by removing the added columns
        $table = $this->table('lehrstuhl');

        $columns = [
            'praktikum',
            'modulemanagement',
            'masterbi',
            'project_studies',
            'projectstudiesoffer',
            'rights',
            'awards',
            'lehrauftraege',
            'evaluation',
            'thesis',
            'thesisoffer',
            'hiwis',
            'rotationlists'
        ];

        foreach ($columns as $column) {
            $table->removeColumn($column);
        }

        $table->update();
    }
}
