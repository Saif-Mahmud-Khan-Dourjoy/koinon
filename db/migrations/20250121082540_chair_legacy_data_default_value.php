<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChairLegacyDataDefaultValue extends AbstractMigration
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
        $columns = [
            'central_teaching',
            'deputat_req',
            'kennzahlen_req',
            'drittmittelantraege_req',
            'codeofconduct',
            'praktikum',
            'modulemanagement',
            'masterbi',
            'projectstudiesoffer', //
            'rights',
            'awards',
            'lehrauftraege',
            'evaluation',
            'thesisoffer', //
            'hiwis',
            'rotationlists'
        ];

        $query = [];

        foreach ($columns as $column) {
            $query[] = "
                $column = CASE 
                    WHEN d.internal = 1 THEN 1
                    WHEN d.internal = 0 THEN 0
                    ELSE $column
                END";
        }

        $query[] = "thesis = 1";
        $query[] = "project_studies = 1";
        // $query[] = "thesisoffer = 1";
        // $query[] = "projectstudiesoffer = 1";

        $updateSQL = implode(",\n", $query);

        $this->execute("
            UPDATE lehrstuhl
            INNER JOIN department d ON lehrstuhl.department = d.id
            SET 
                $updateSQL
        ");
    }
}
