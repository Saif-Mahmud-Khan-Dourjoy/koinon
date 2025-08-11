<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateMenuIdInLangContentForTimeTracking extends AbstractMigration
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
        $rows = [
            400 => 'time_tracking_contract_management',
            401 => 'time_tracking_chair_overview',
            402 => 'time_tracking_chair_leave_request',
            403 => 'time_tracking_absence',
            404 => 'time_tracking_info',
            405 => 'time_tracking_contract_overview',
            406 => 'time_tracking_overview',
            407 => 'time_tracking_administration',
            408 => 'time_tracking_info',
            409 => 'time_tracking_chair_export',
        ];

        foreach ($rows as $id => $menuId) {
            $this->execute("UPDATE lang__content SET menu_id = '$menuId' WHERE id = $id");
        }
    }
}
