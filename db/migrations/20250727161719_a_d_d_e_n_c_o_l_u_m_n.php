<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ADDENCOLUMN extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('vorlesung_type');
        $table->addColumn('art_en', 'string', [
            'limit' => 255,
            'null' => true
        ])
            ->update();
    }
}
