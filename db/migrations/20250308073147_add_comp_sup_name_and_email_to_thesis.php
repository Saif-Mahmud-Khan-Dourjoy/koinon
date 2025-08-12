<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddCompSupNameAndEmailToThesis extends AbstractMigration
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
        $table = $this->table('lehre__abschlussarbeiten');

        $table->addColumn('comp_sup_name', 'string', ['limit' => 255,'null' => true,'collation' => 'utf8mb4_0900_ai_ci','after' => 'company_type',])
            ->addColumn('comp_sup_mail', 'string', ['limit' => 255,'null' => true,'collation' => 'utf8mb4_0900_ai_ci','after' => 'comp_sup_name',])
            ->update();
    }

}
