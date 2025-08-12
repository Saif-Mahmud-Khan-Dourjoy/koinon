<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateDeContentLA extends AbstractMigration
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
    public function up(): void
    {
        $this->execute("
        UPDATE lang__content 
        SET 
            de = CASE 
                WHEN id = 26 THEN '<h2>Export für Daten von verlängerten und neuen Lehraufträgen</h2>'
                WHEN id = 27 THEN '<h2>Export für Daten von verlängerten Lehraufträgen</h2>'
                WHEN id = 28 THEN '<h2>Export für Unterlagen der Lehraufträgen</h2>'
                WHEN id = 30 THEN '<h2>Export für Daten von neuen Lehraufträgen</h2>'
            END
        WHERE id IN (26, 27, 28, 30)
    ");
    }
}
