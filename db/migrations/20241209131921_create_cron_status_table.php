<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

final class CreateCronStatusTable extends AbstractMigration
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
        $table = $this->table('cron_status', ['id' => false, 'primary_key' => 'job_name']);
        $table->addColumn("job_name", "string", ["null" => false, "default" => null])
            ->addColumn("status", "text", ["null" => true, "default" => null])
            ->addColumn("output", "text", ["null" => true, "default" => null, "limit" => MySqlAdapter::TEXT_LONG])
            ->addColumn("last_update", "datetime", ["null" => false, "default" => "CURRENT_TIMESTAMP", "update" => "CURRENT_TIMESTAMP"])
            ->changePrimaryKey("job_name")
            ->create();
    }
}
