<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLaConfigurationOption extends AbstractMigration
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
        $table = $this->table('lehrauftraege__config__options__new');
        $table
            ->addColumn('config', 'string', [
                'null'  => false,
                'limit' => 150,
            ])
            ->create();

        $rows = [
            ['config' => 'checkbox_after_form'],
            ['config' => 'sdg_question'],
            ['config' => 'modulnumber'],
            ['config' => 'no_study_program'],
            ['config' => 'dozent_without_degree_question'],
            ['config' => 'general_justification'],
            ['config' => 'remuneration_justification'],
            ['config' => 'justification_compulsory_course'],
            ['config' => 'curriculum_vitae'],
            ['config' => 'publication_list'],
            ['config' => 'highest_degree'],
            ['config' => 'anerkennung_facharzt'],
            ['config' => 'visum'],
            ['config' => 'deans_email'],
            ['config' => 'account_creator_entity'],
            ['config' => 'kostenstelle_school'],
            ['config' => 'founds_school'],
            ['config' => 'kompensationszahlungen'],
            ['config' => 'ask_abroad_online'],
        ];

        $table->insert($rows)->saveData();
    }

}
