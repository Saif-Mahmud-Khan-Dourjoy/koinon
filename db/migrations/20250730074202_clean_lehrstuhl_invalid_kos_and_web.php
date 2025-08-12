<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CleanLehrstuhlInvalidKosAndWeb extends AbstractMigration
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
        $this->execute("
            UPDATE lehrstuhl
            SET kostenstelle = CASE
                WHEN id = 1 THEN '0'
                ELSE NULL
            END
            WHERE kostenstelle IS NOT NULL
              AND (LENGTH(TRIM(kostenstelle)) != 10 OR kostenstelle NOT REGEXP '^[0-9]{10}$');
        ");

        $this->execute("
            UPDATE lehrstuhl
            SET web = NULL
            WHERE web IS NOT NULL
              AND web NOT LIKE '%tum.de%';
        ");
    }
}
