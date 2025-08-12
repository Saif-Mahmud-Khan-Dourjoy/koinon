<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSourceSDG extends AbstractMigration  // #751 Database: new table about SDG and some changes/new questions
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
        $table = $this->table('source__sdg');
        $table->addColumn('SDG_DE', 'string', ['limit' => 255])
            ->addColumn('SDG_EN', 'string', ['limit' => 255])
            ->create();

        $data = [
            ['SDG_DE' => 'SDG 1: Keine Armut', 'SDG_EN' => 'SDG 1: No Poverty'],
            ['SDG_DE' => 'SDG 2: Kein Hunger', 'SDG_EN' => 'SDG 2: Zero Hunger'],
            ['SDG_DE' => 'SDG 3: Gesundheit und Wohlergehen', 'SDG_EN' => 'SDG 3: Good Health and Well-being'],
            ['SDG_DE' => 'SDG 4: Hochwertige Bildung', 'SDG_EN' => 'SDG 4: Quality Education'],
            ['SDG_DE' => 'SDG 5: Geschlechtergleichheit', 'SDG_EN' => 'SDG 5: Gender Equality'],
            ['SDG_DE' => 'SDG 6: Sauberes Wasser und Sanitärversorgung', 'SDG_EN' => 'SDG 6: Clean Water and Sanitation'],
            ['SDG_DE' => 'SDG 7: Bezahlbare und saubere Energie', 'SDG_EN' => 'SDG 7: Affordable and Clean Energy'],
            ['SDG_DE' => 'SDG 8: Menschenwürdige Arbeit und Wirtschaftswachstum', 'SDG_EN' => 'SDG 8: Decent Work and Economic Growth'],
            ['SDG_DE' => 'SDG 9: Industrie, Innovation und Infrastruktur', 'SDG_EN' => 'SDG 9: Industry, Innovation and Infrastructure'],
            ['SDG_DE' => 'SDG 10: Weniger Ungleichheiten', 'SDG_EN' => 'SDG 10: Reduced Inequalities'],
            ['SDG_DE' => 'SDG 11: Nachhaltige Städte und Gemeinden', 'SDG_EN' => 'SDG 11: Sustainable Cities and Communities'],
            ['SDG_DE' => 'SDG 12: Nachhaltige/r Konsum und Produktion', 'SDG_EN' => 'SDG 12: Responsible Consumption and Production'],
            ['SDG_DE' => 'SDG 13: Maßnahmen zum Klimaschutz', 'SDG_EN' => 'SDG 13: Climate Action'],
            ['SDG_DE' => 'SDG 14: Leben unter Wasser', 'SDG_EN' => 'SDG 14: Life Below Water'],
            ['SDG_DE' => 'SDG 15: Leben an Land', 'SDG_EN' => 'SDG 15: Life on Land'],
            ['SDG_DE' => 'SDG 16: Frieden, Gerechtigkeit und starke Institutionen', 'SDG_EN' => 'SDG 16: Peace, Justice and Strong Institutions'],
            ['SDG_DE' => 'SDG 17: Partnerschaften zur Erreichung der Ziele', 'SDG_EN' => 'SDG 17: Partnerships for the Goals'],
        ];

        $this->table('source__sdg')->insert($data)->saveData();
    }
}
