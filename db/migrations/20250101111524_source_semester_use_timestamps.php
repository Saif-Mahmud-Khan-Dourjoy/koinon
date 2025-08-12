<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SourceSemesterUseTimestamps extends AbstractMigration
{
    public function up(): void
    {
        $semester_table = $this->table('source__semester');
        $semester_table->truncate();
        $semester_table
            ->changeColumn('validFrom', 'datetime', ['null' => true, 'default' => null])
            ->changeColumn('validUntil', 'datetime', ['null' => true, 'default' => null])
            ->changeColumn('lecturesFrom', 'datetime', ['null' => true, 'default' => null])
            ->changeColumn('lecturesUntil', 'datetime', ['null' => true, 'default' => null])
            ->removeColumn('id')
            ->changePrimaryKey(['key'])
            ->save();


        $study_year_table = $this->table('source__year');
        $study_year_table->truncate();
        $study_year_table
            ->changeColumn('validFrom', 'datetime', ['null' => true, 'default' => null])
            ->changeColumn('validUntil', 'datetime', ['null' => true, 'default' => null])
            ->removeColumn('id')
            ->changePrimaryKey(['uid'])
            ->save();
    }

    public function down(): void
    {
        $semester_table = $this->table('source__semester');
        $semester_table->truncate();
        $semester_table
            ->changeColumn('validFrom', 'string', ['null' => true, 'default' => null])
            ->changeColumn('validUntil', 'string', ['null' => true, 'default' => null])
            ->changeColumn('lecturesFrom', 'string', ['null' => true, 'default' => null])
            ->changeColumn('lecturesUntil', 'string', ['null' => true, 'default' => null])
            ->addColumn('id', 'integer', ['null' => false, 'default' => null])
            ->save();

        $study_year_table = $this->table('source__year');
        $study_year_table->truncate();
        $study_year_table
            ->changeColumn('validFrom', 'string', ['null' => true, 'default' => null])
            ->changeColumn('validUntil', 'string', ['null' => true, 'default' => null])
            ->addColumn('id', 'integer', ['null' => false, 'default' => null])
            ->save();
    }
}
