<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RemoveThesisPageTitleFromLangContent91 extends AbstractMigration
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
    public function up()
    {
        // Use a raw SQL query to update the specific row
        $this->execute("
            UPDATE lang__content
            SET de = REPLACE(de, '<h1>Abschlussarbeiten</h1>', ''),
                en = REPLACE(en, '<h1>Theses</h1>', '')
            WHERE id = 91;
        ");
    }

    public function down()
    {
        // Revert the changes by adding the removed text back
        $this->execute("
            UPDATE lang__content
            SET de = CONCAT('<h1>Abschlussarbeiten</h1>', de),
                en = CONCAT('<h1>Theses</h1>', en)
            WHERE id = 91;
        ");
    }
}
