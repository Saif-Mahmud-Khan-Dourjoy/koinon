<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RemoveThirdPartyAndCodFromDb extends AbstractMigration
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
        $this->table('code_of_conduct')->drop()->save();
        $this->table('drittmittelantraege')->drop()->save();
    }
}