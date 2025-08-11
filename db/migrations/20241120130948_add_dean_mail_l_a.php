<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDeanMailLA extends AbstractMigration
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
        $exists = $this->fetchRow("SELECT * FROM lehrauftrag__config WHERE config = 'deans_mail_required'");

        // Insert only if the configuration does not exist
        if (!$exists) {
            // Insert the new configuration value
            $this->table('lehrauftrag__config')
                ->insert(['config' => 'deans_mail_required', 'value' => '0'])
                ->save();
        }
    }
    public function down(): void
    {
        // Remove the configuration value
        $this->execute("DELETE FROM lehrauftrag__config WHERE config = 'deans_mail_required'");
    }
}
