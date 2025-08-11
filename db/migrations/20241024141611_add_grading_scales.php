<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddGradingScales extends AbstractMigration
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
        $table = $this->table("grading_sys");
        $table->addColumn("grading_scale_key", "string", ["null" => true, "default" => null, "after" => "grading_scale_name"])
            ->addColumn("key", "string", ["null" => true, "default" => null, "after" => "grade_id"])
            ->addColumn("grade_comment_key", "string", ["null" => true, "default" => null, "after" => "grade_comment_uid"])
            ->addColumn("order", "decimal", ["null" => true, "default" => null, "after" => "grade_id", 'precision' => 5, "scale" => 1]) // equal to the value
            ->addColumn("grade_type", "string", ["null" => true, "default" => null, "after" => "abschlussid"])->update();

        if ($this->isMigratingUp()) {
            // fill in the new columns with reasonable data
            $this->execute("UPDATE grading_sys SET grading_scale_key='DE1'");
            $this->execute("UPDATE grading_sys SET grade_comment_key='U' WHERE grade_comment_uid='8'");
            $this->execute("UPDATE grading_sys SET grade_comment_key='W' WHERE grade_comment_uid='29'");
            $this->execute("UPDATE grading_sys SET `order`=((CAST(grade_id AS DECIMAL(8, 2))-21)/10)");
            $this->execute("UPDATE grading_sys SET `key`=REPLACE(CAST(`order` AS CHAR(3)), '.', ',')");
            $this->execute("UPDATE grading_sys SET grade_type=IF(grade_id < 70, 'POSITIVE', 'NEGATIVE')");

            $table->insert(['id' => 31, 'tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1, 'key' => '1,0', 'grade_en' => '1,0 - very good', 'grade_de' => '1,0 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.1, 'key' => '1,1', 'grade_en' => '1,1 - very good', 'grade_de' => '1,1 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.2, 'key' => '1,2', 'grade_en' => '1,2 - very good', 'grade_de' => '1,2 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.3, 'key' => '1,3', 'grade_en' => '1,3 - very good', 'grade_de' => '1,3 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.4, 'key' => '1,4', 'grade_en' => '1,4 - very good', 'grade_de' => '1,4 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.5, 'key' => '1,5', 'grade_en' => '1,5 - very good', 'grade_de' => '1,5 - sehr gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.6, 'key' => '1,6', 'grade_en' => '1,6 - good', 'grade_de' => '1,6 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.7, 'key' => '1,7', 'grade_en' => '1,7 - good', 'grade_de' => '1,7 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.8, 'key' => '1,8', 'grade_en' => '1,8 - good', 'grade_de' => '1,8 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 1.9, 'key' => '1,9', 'grade_en' => '1,9 - good', 'grade_de' => '1,9 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2, 'key' => '2,0', 'grade_en' => '2,0 - good', 'grade_de' => '2,0 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.1, 'key' => '2,1', 'grade_en' => '2,1 - good', 'grade_de' => '2,1 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.2, 'key' => '2,2', 'grade_en' => '2,2 - good', 'grade_de' => '2,2 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.3, 'key' => '2,3', 'grade_en' => '2,3 - good', 'grade_de' => '2,3 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.4, 'key' => '2,4', 'grade_en' => '2,4 - good', 'grade_de' => '2,4 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.5, 'key' => '2,5', 'grade_en' => '2,5 - good', 'grade_de' => '2,5 - gut', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.6, 'key' => '2,6', 'grade_en' => '2,6 - satisfactory', 'grade_de' => '2,6 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.7, 'key' => '2,7', 'grade_en' => '2,7 - satisfactory', 'grade_de' => '2,7 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.8, 'key' => '2,8', 'grade_en' => '2,8 - satisfactory', 'grade_de' => '2,8 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 2.9, 'key' => '2,9', 'grade_en' => '2,9 - satisfactory', 'grade_de' => '2,9 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3, 'key' => '3,0', 'grade_en' => '3,0 - satisfactory', 'grade_de' => '3,0 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.1, 'key' => '3,1', 'grade_en' => '3,1 - satisfactory', 'grade_de' => '3,1 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.2, 'key' => '3,2', 'grade_en' => '3,2 - satisfactory', 'grade_de' => '3,2 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.3, 'key' => '3,3', 'grade_en' => '3,3 - satisfactory', 'grade_de' => '3,3 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.4, 'key' => '3,4', 'grade_en' => '3,4 - satisfactory', 'grade_de' => '3,4 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.5, 'key' => '3,5', 'grade_en' => '3,5 - satisfactory', 'grade_de' => '3,5 - befriedigend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.6, 'key' => '3,6', 'grade_en' => '3,6 - sufficient', 'grade_de' => '3,6 - ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.7, 'key' => '3,7', 'grade_en' => '3,7 - sufficient', 'grade_de' => '3,7 - ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.8, 'key' => '3,8', 'grade_en' => '3,8 - sufficient', 'grade_de' => '3,8 - ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 3.9, 'key' => '3,9', 'grade_en' => '3,9 - sufficient', 'grade_de' => '3,9 - ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4, 'key' => '4,0', 'grade_en' => '4,0 - sufficient', 'grade_de' => '4,0 - ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.1, 'key' => '4,1', 'grade_en' => '4,1 - fail', 'grade_de' => '4,1 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.2, 'key' => '4,2', 'grade_en' => '4,2 - fail', 'grade_de' => '4,2 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.3, 'key' => '4,3', 'grade_en' => '4,3 - fail', 'grade_de' => '4,3 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.4, 'key' => '4,4', 'grade_en' => '4,4 - fail', 'grade_de' => '4,4 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.5, 'key' => '4,5', 'grade_en' => '4,5 - fail', 'grade_de' => '4,5 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.6, 'key' => '4,6', 'grade_en' => '4,6 - fail', 'grade_de' => '4,6 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.7, 'key' => '4,7', 'grade_en' => '4,7 - fail', 'grade_de' => '4,7 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.8, 'key' => '4,8', 'grade_en' => '4,8 - fail', 'grade_de' => '4,8 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 4.9, 'key' => '4,9', 'grade_en' => '4,9 - fail', 'grade_de' => '4,9 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 5, 'key' => '5,0', 'grade_en' => '5,0 - fail', 'grade_de' => '5,0 - nicht ausreichend', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 5, 'key' => '5,0', 'grade_en' => '5,0 - fail / U - void/fraud', 'grade_de' => '5,0 - nicht ausreichend / U - Ungültig/Täuschung', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'grade_comment_key' => 'U', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 5, 'key' => '5,0', 'grade_en' => '5,0 - fail / W - not submitted', 'grade_de' => '5,0 - nicht ausreichend / W - Nicht abgegeben', 'grading_scale_name' => 'Exakt - 1,0; 1,1; 1,2; 1,3; 1,4; ... ; 5,0', 'grading_scale_key' => 'DE3', 'grade_comment_key' => 'W', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 400, 'key' => 'B', 'grade_en' => 'B - pass', 'grade_de' => 'B - bestanden', 'grading_scale_name' => 'ADPO/APSO - bestanden, nicht bestanden', 'grading_scale_key' => 'DE4', 'abschlussid' => 16, 'grade_type' => 'POSITIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 9900, 'key' => 'N', 'grade_en' => 'N - fail', 'grade_de' => 'N - nicht bestanden', 'grading_scale_name' => 'ADPO/APSO - bestanden, nicht bestanden', 'grading_scale_key' => 'DE4', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 9900, 'key' => 'N', 'grade_en' => 'N - fail / U - void/fraud', 'grade_de' => 'N - nicht bestanden / U - Ungültig/Täuschung', 'grading_scale_name' => 'ADPO/APSO - bestanden, nicht bestanden', 'grading_scale_key' => 'DE4', 'grade_comment_key' => 'U', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])
                ->insert(['tumonline_id' => 'UNKNOWN', 'grade_id' => -1, 'order' => 9900, 'key' => 'N', 'grade_en' => 'N - fail / W - not submitted', 'grade_de' => 'N - nicht bestanden / W - Nicht abgegeben', 'grading_scale_name' => 'ADPO/APSO - bestanden, nicht bestanden', 'grading_scale_key' => 'DE4', 'grade_comment_key' => 'W', 'abschlussid' => 16, 'grade_type' => 'NEGATIVE', ])->saveData();
        } else {
            // remove all grading scales that were added during the migration
            $this->execute("DELETE FROM grading_sys WHERE grading_scale_key!='DE1'");
        }
    }
}
