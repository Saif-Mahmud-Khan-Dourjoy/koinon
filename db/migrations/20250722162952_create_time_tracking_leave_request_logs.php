<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTimeTrackingLeaveRequestLogs extends AbstractMigration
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

        $table = $this->table('time_tracking_leave_request_logs');
        $table->addColumn('leave_request_id', 'integer', [
            'signed' => false,
            'null' => false,
            'comment' => 'References time_tracking_leave_requests.id'
        ])
        ->addColumn('action_type', 'enum', [
            'values' => ['approved', 'rejected', 'deleted', 'modified'],
            'null' => false,
            'comment' => 'Type of action performed on the leave request'
        ])
        ->addColumn('performed_by', 'string', [
            'limit' => 50,
            'null' => false,
            'comment' => 'Username of person who performed the action'
        ])
        ->addColumn('previous_status', 'integer', [
            'limit' => \Phinx\Db\Adapter\MysqlAdapter::INT_TINY,
            'null' => true,
            'comment' => 'Previous leave_status before the action'
        ])
        ->addColumn('new_status', 'integer', [
            'limit' => \Phinx\Db\Adapter\MysqlAdapter::INT_TINY,
            'null' => true,
            'comment' => 'New leave_status after the action'
        ])
        ->addColumn('remarks', 'text', [
            'null' => true,
            'comment' => 'Additional comments or reason for the action'
        ])
        ->addColumn('ip_address', 'string', [
            'limit' => 45,
            'null' => true,
            'comment' => 'IP address of the user performing the action'
        ])
        ->addColumn('user_agent', 'text', [
            'null' => true,
            'comment' => 'Browser user agent string'
        ])
        ->addColumn('created_at', 'datetime', [
            'default' => 'CURRENT_TIMESTAMP',
            'null' => false,
            'comment' => 'Timestamp when the log entry was created'
        ])
        ->addIndex(['leave_request_id'], ['name' => 'idx_leave_request_id'])
        ->addIndex(['action_type'], ['name' => 'idx_action_type'])
        ->addIndex(['performed_by'], ['name' => 'idx_performed_by'])
        ->addIndex(['created_at'], ['name' => 'idx_created_at'])
        ->addForeignKey('leave_request_id', 'time_tracking_leave_requests', 'id', [
            'delete' => 'CASCADE',
            'update' => 'CASCADE',
            'constraint' => 'fk_leave_request_logs_leave_request_id'
        ])
        ->create();
    }
}
