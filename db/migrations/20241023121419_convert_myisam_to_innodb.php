<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ConvertMyisamToInnodb extends AbstractMigration
{
    public function up()
    {
        $adapter = $this->getAdapter();

        $tables = $adapter->query(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND ENGINE = 'MyISAM'"
        );

        foreach ($tables->fetchAll() as $table) {
            $tableName = $table['TABLE_NAME'];
            $this->execute(sprintf(
                "ALTER TABLE `%s` ENGINE=InnoDB",
                $tableName
            ));

            $this->output->writeln(sprintf(
                'Converted table %s from MyISAM to InnoDB',
                $tableName
            ));
        }
    }
}
