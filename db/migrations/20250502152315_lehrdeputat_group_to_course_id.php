<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LehrdeputatGroupToCourseId extends AbstractMigration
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
        if ($this->isMigratingUp()) {
            $this->execute("UPDATE lehrdeputat__veranstaltungen
JOIN (
SELECT source__course_groups_service.group_uid as group_uid, source__course_groups_service.course_uid as course_uid
FROM source__course_groups_service
GROUP BY source__course_groups_service.group_uid, source__course_groups_service.course_uid
) data ON lehrdeputat__veranstaltungen.lvnr=data.group_uid
SET lehrdeputat__veranstaltungen.lvnr=data.course_uid
WHERE data.course_uid IS NOT NULL");
        }
    }
}
