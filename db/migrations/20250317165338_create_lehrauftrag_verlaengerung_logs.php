<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateLehrauftragVerlaengerungLogs extends AbstractMigration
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
        $table = $this->table('lehrauftrag__verlaengerung_logs', [
            'id' => false,
            'primary_key' => ['id']
        ]);

        $table->addColumn('id', 'integer', [
            'identity' => true,
            'signed'   => false,
        ])

            ->addColumn('vlg_id', 'integer', [
                'null' => false,
            ])

            ->addColumn('action', 'string', [
                'null'      => true,
                'default'   => null,
                'limit'     => 9999,
                'collation' => 'utf8mb4_0900_ai_ci',
            ])

            ->addColumn('action_de', 'text', [
                'null'      => true,
                'default'   => null,
                'collation' => 'utf8mb4_0900_ai_ci',
            ])

            ->addColumn('username', 'string', [
                'null'      => true,
                'default'   => null,
                'limit'     => 255,
                'collation' => 'utf8mb4_0900_ai_ci',
            ])

            ->addColumn('timestamp', 'biginteger', [
                'null'      => true,
                'default'   => null,
            ])

            ->addColumn('ip', 'string', [
                'null'      => true,
                'default'   => null,
                'limit'     => 255,
                'collation' => 'utf8mb4_0900_ai_ci',
            ])

            ->create();
    }
}
