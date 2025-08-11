<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLaFiles extends AbstractMigration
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
        $table = $this->table('lehrauftraege__files__new');

        $table
            ->addColumn('type',         'string',  ['null' => false, 'limit' => 255])
            ->addColumn('sig_required', 'boolean',  ['null' => false, 'default' => true])
            ->create();
        $this->execute("
                INSERT INTO lehrauftraege__files__new (id, type, sig_required) VALUES
                (1, 'general_justification',           1),
                (2, 'remuneration_justification',      1),
                (3, 'justification_compulsory_course', 1),
                (4, 'curriculum_vitae',                1),
                (5, 'publication_list',                1),
                (6, 'highest_degree',                  1),
                (7, 'anerkennung_facharzt',            1),
                (8, 'visum',                           1),
                (9, 'personal_bogen',                  1)
            ");
    }
}
