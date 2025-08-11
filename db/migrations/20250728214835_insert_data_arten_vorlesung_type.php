<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertDataArtenVorlesungType extends AbstractMigration
{

    public function change(): void
    {
        $this->execute("
            UPDATE `vorlesung_type`
            SET `art_en` = CASE `name`
                WHEN 'Vorlesung'                   THEN 'Lecture'
                WHEN 'Übung'                       THEN 'Exercise'
                WHEN 'Seminar'                     THEN 'Seminar'
                WHEN 'Tutorium'                    THEN 'Tutorial'
                WHEN 'Praktikum'                   THEN 'Internship'
                WHEN 'Geländetage / Exkursion'    THEN 'Field days / Excursion'
                WHEN 'Entwurfsprojekte'            THEN 'Design project'
                ELSE `art_en`
            END
            WHERE `id` IN (1,2,3,4,5,6,7);
        ");
    }
}
