<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddWorkConfigurationsToHiwis extends AbstractMigration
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
        $table = $this->table('hiwis');

        $table->addColumn('working_on_weekend', 'integer', [
                'default' => 0,
                'null' => false,
                'comment' => 'Allow working on weekends (0 = no, 1 = yes)'
            ])
            ->addColumn('working_on_public_holidays', 'integer', [
                'default' => 0,
                'null' => false,
                'comment' => 'Allow working on public holidays (0 = no, 1 = yes)'
            ])
            ->addColumn('working_at_night', 'integer', [
                'default' => 0,
                'null' => false,
                'comment' => 'Allow working at night (22:00-06:00) (0 = no, 1 = yes)'
            ])
            ->addColumn('extra_hours_allowed', 'integer', [
                'default' => 0,
                'null' => false,
                'comment' => 'Allow extra working hours (0 = no, 1 = yes)'
            ])
            ->update();
    }
}
