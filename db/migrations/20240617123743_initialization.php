<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Initialization extends AbstractMigration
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
    private function initializationIsDone(): bool
    {
        $dbName = $this->getAdapter()->getOption('name');

        $sql_statement = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbName';";
        $number_of_tables = $this->fetchRow($sql_statement)[0];

        return $number_of_tables > 1; // phinxlog table will be present already
    }

    public function up(): void
    {
        if($this->initializationIsDone()) {
            echo("The initialization of the DB already happened. Skipping.\n");
            return;
        }

        echo("Running the DB initialization\n");

        $directory = dirname(__FILE__) . '/init/';

        if (!is_dir($directory)) {
            throw new RuntimeException("Directory does not exist: $directory");
        }

        $files = glob($directory . '*.sql');

        foreach ($files as $file) {
            echo("Processing file: '$file'\n");

            $sql = file_get_contents($file);
            $this->execute($sql);
        }

        echo("Initialization is done\n");
    }

    public function down(): void
    {
        $dbName = $this->getAdapter()->getOption('name');
        $this->execute("drop database $dbName ;");
        $this->execute("create database $dbName ;");
    }
}
