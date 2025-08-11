<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InsertConfigDataIntoLehrauftragConfig extends AbstractMigration
{
    public function up()
    {
        // Inserting data into the lehrauftrag__config table
        $this->table('lehrauftrag__config')
            ->insert([
                ['config' => 'justification_compulsory_required', 'value' => '1'],
                ['config' => 'rem_justification_required', 'value' => '1'],
                ['config' => 'publication_list_required', 'value' => '1']
            ])
            ->saveData();
    }

    public function down()
    {
        // Removing the data if rolling back
        $this->execute("DELETE FROM lehrauftrag__config WHERE config IN ('justification_compulsory_required', 'rem_justification_required', 'publication_list_required')");
    }
}
