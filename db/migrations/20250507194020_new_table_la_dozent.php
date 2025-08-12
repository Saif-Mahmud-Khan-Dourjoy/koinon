<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class NewTableLaDozent extends AbstractMigration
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
        $table = $this->table('lehrauftraege__dozent__new');

        $table
            ->addColumn('active',               'boolean', ['null' => false, 'default' => 1])
            ->addColumn('gender',               'integer', ['null' => true])
            ->addColumn('titel',                'string', ['null' => true, 'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('personal_name',       'string',  ['null' => false, 'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('family_name',         'string',  ['null' => false, 'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('birth_place',         'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('birth_country',       'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('current_citizenships','string',  ['null' => true,  'limit' => 255, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('former_citizenships', 'string',  ['null' => true,  'limit' => 255, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('dozent_without_degree','integer',['null' => false, 'default' => 0])
            ->addColumn('private_email',       'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('tum_username',        'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('tum_previously',      'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('honorar_prof',        'integer', ['null' => true])
            ->addColumn('tum_lehrerfahrung',   'integer', ['null' => true])
            ->addColumn('lehrerfahrung',       'integer', ['null' => true])
            ->addColumn('lehrdeputate_erf',    'integer', ['null' => true])
            ->addColumn('weitere_la',          'integer', ['null' => true])
            ->addColumn('agreement',           'integer', ['null' => true])

            ->addColumn('country',            'string',  ['null' => true,  'limit' => 255, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('city',               'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('zip',                'string',  ['null' => true,  'limit' => 10,  'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('street',            'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('house_number',      'string',  ['null' => true,  'limit' => 10,  'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('phone_country_code', 'string', ['null' => true, 'limit' => 10, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('phone_number',      'string',  ['null' => true,  'limit' => 20,  'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('iban_encrypted',    'binary',  ['null' => true,  'limit' => 255])

            ->addColumn('account_number',    'string',  ['null' => true,  'limit' => 34,  'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('routing_number',    'string',  ['null' => true,  'limit' => 34,  'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('bank_name',         'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('bic_encrypted',     'binary',  ['null' => true,  'limit' => 255])
            ->addColumn('files',               'string',  ['null' => true,  'limit' => 100, 'collation' => 'utf8mb4_0900_ai_ci'])
            ->addColumn('timestamp_files',     'integer', ['null' => true])
            ->create();
    }
}
