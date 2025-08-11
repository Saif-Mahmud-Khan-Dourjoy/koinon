<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSdgQuestionRequiredToLehrauftragConfig extends AbstractMigration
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
        $tableName = 'lehrauftrag__config';

        $this->execute("
            INSERT INTO `$tableName` (`config`, `value`)
            VALUES ('sdg_question_required', '0')
        ");
    }
}
