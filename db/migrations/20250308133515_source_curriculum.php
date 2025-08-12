<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SourceCurriculum extends AbstractMigration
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

        // Create curriculum_data table
        $this->table('source__curriculum_version_service', ['id' => false, 'primary_key' => ['curriculum_version_uid']])
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('code', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('curriculum_uid', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('name', 'text', ['null' => true])
            ->addColumn('valid_from', 'date', ['null' => true])
            ->addColumn('valid_until', 'date', ['null' => true])
            ->addColumn('continued_until', 'date', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['curriculum_version_uid'], ['unique' => true])
            ->create();

        $this->table('source__curriculum_organisation_uids')
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 255])
            ->addColumn('organisation_uid', 'string', ['limit' => 50])
            ->addIndex(['curriculum_version_uid', 'organisation_uid'], ['unique' => true])
            ->create();

        // Create modules table
        $this->table('source__curriculum_modules_elements', ['id' => false, 'primary_key' => ['module_uid']])
            ->addColumn('module_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('bring_forward_option', 'boolean', ['null' => true])
            ->addColumn('code', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('organisation_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('parent_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('part_of_curriculum', 'boolean', ['null' => true])
            ->addColumn('valid_from', 'date', ['null' => true])
            ->addColumn('valid_until', 'date', ['null' => true])
            ->addColumn('type', 'string', ['limit' => 512,'null' => true])
            ->addColumn('credits', 'integer', ['null' => true])
            ->addColumn('module_details_link', 'string', ['null' => true])
            ->addColumn('requirement', 'boolean', ['null' => true])
            ->addColumn('template_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('weight', 'integer', ['null' => true])
            ->addColumn('title_de', 'string', ['limit' => 512,'null' => true])
            ->addColumn('title_en', 'string', ['limit' => 512,'null' => true])
            ->addColumn('comment_de', 'text', ['null' => true])
            ->addColumn('comment_en', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['module_uid'], ['unique' => true])
            ->create();

        // Create exam_elements table
        $this->table('source__curriculum_exam_elements', ['id' => false, 'primary_key' => ['exam_uid']])
            ->addColumn('exam_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('bring_forward_option', 'boolean', ['null' => false])
            ->addColumn('code', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('order', 'integer', ['null' => true])
            ->addColumn('organisation_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('parent_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('part_of_curriculum', 'boolean', ['null' => true])
            ->addColumn('valid_from', 'date', ['null' => true])
            ->addColumn('valid_until', 'date', ['null' => true])
            ->addColumn('course_identity_code_uids', 'string', ['null' => true])
            ->addColumn('credits', 'integer', ['null' => true])
            ->addColumn('priority', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('requirement', 'boolean', ['null' => false])
            ->addColumn('weight', 'integer', ['default' => 1])
            ->addColumn('title_de', 'string', ['null' => true])
            ->addColumn('title_en', 'string', ['null' => true])
            ->addColumn('type', 'string', ['null' => true])
            ->addColumn('winter_order', 'integer', ['null' => true])
            ->addColumn('winter_shortTitle_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('winter_shortTitle_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('winter_title_de', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('winter_title_en', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('summer_order', 'integer', ['null' => true])
            ->addColumn('summer_shortTitle_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('summer_shortTitle_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('summer_title_de', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('summer_title_en', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('comment_de', 'text', ['null' => true])
            ->addColumn('comment_en', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['exam_uid'], ['unique' => true])
            ->addForeignKey('parent_uid', 'source__curriculum_modules_elements', 'module_uid', ['delete' => 'CASCADE'])
            ->create();

        // Create opportunity_elements table
        $this->table('source__curriculum_opportunity_elements', ['id' => false, 'primary_key' => ['opportunity_uid']])
            ->addColumn('opportunity_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('bring_forward_option', 'boolean', ['null' => true])
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('organisation_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('parent_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('part_of_curriculum', 'boolean', ['null' => true])
            ->addColumn('order', 'integer', ['null' => true])
            ->addColumn('title_de', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('title_en', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('type', 'string', ['null' => true])
            ->addColumn('valid_from', 'date', ['null' => true])
            ->addColumn('valid_until', 'date', ['null' => true])
            ->addColumn('course_identity_code_uids', 'string', ['null' => true])
            ->addColumn('comment_de', 'text', ['null' => true])
            ->addColumn('comment_en', 'text', ['null' => true])
            ->addColumn('winter_order', 'integer', ['null' => true])
            ->addColumn('winter_shortTitle_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('winter_shortTitle_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('winter_title_de', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('winter_title_en', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('summer_order', 'integer', ['null' => true])
            ->addColumn('summer_shortTitle_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('summer_shortTitle_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('summer_title_de', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('summer_title_en', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['opportunity_uid'], ['unique' => true])
            ->addForeignKey('parent_uid', 'source__curriculum_modules_elements', 'module_uid', ['delete' => 'CASCADE'])
            ->create();

        // Create curriculum_elements and children table (Element and Children both in Same table)
        $this->table('source__curriculum_structure_children', ['id' => false, 'primary_key' => ['element_uid']])
            ->addColumn('element_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('bring_forward_option', 'boolean', ['null' => true])
            ->addColumn('parent_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('code', 'string', ['null' => true])
            ->addColumn('comment_de', 'text', ['null' => true])
            ->addColumn('comment_en', 'text', ['null' => true])
            ->addColumn('curriculum_version_uid', 'string', ['limit' => 50])
            ->addColumn('order', 'integer', ['null' => true])
            ->addColumn('part_of_curriculum', 'boolean', ['null' => true])
            ->addColumn('title_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('title_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('type', 'string', ['limit' => 50])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['element_uid'], ['unique' => true])
            ->create();

        // Table for curriculum module node descriptions main
        $this->table('source__curriculum_node_descriptions', ['id' => false, 'primary_key' => ['uid']])
            ->addColumn('uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('node_uid', 'string', ['null' => true])
            ->addColumn('semester_key_valid_from', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('status', 'text', ['limit' => 512,'null' => true])
            ->addIndex(['uid'], ['unique' => true])
            ->create();

    // Table for curriculum module node descriptions fields
        $this->table('source__curriculum_node_field')
            ->addColumn('item_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('grouping', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('i18n_value_de', 'text', ['null' => true])
            ->addColumn('i18n_value_en', 'text', ['null' => true])
            ->addColumn('key', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('label_de', 'text', ['null' => true])
            ->addColumn('label_en', 'text', ['null' => true])
            ->addColumn('order', 'integer', ['null' => true])
            ->addColumn('type', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('value', 'text', ['null' => true])
            ->addForeignKey('item_uid', 'source__curriculum_node_descriptions', 'uid', ['delete' => 'CASCADE'])
            ->create();


        // Table for curriculum module assigned persons
        $this->table('source__curriculum_assigned_persons', ['id' => false, 'primary_key' => ['node_uid']])
            ->addColumn('node_uid', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('person_uid', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('primary', 'boolean', ['limit' => 255, 'null' => true])
            ->addColumn('role', 'text', ['null' => true])
            ->addIndex(['node_uid'], ['unique' => true])
            ->create();


        // Table for curriculum module node templates
        $this->table('source__curriculum_node_templates', ['id' => false, 'primary_key' => ['template_uid']])
            ->addColumn('template_uid', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('template_code', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('template_name', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('template_organisation_uid', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('template_status', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('node_uid', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('node_name_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('node_name_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('node_comment_de', 'text', ['null' => true])
            ->addColumn('node_comment_en', 'text', ['null' => true])
            ->addColumn('node_credits', 'integer', ['limit' => 50, 'null' => true])
            ->addColumn('node_duration', 'integer', ['limit' => 50, 'null' => true])
            ->addColumn('node_type_uid', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('node_type_key', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('node_type_de', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('node_type_en', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('node_weighting_factor', 'integer', ['limit' => 50, 'null' => true])
            ->addColumn('valid_from', 'date', ['null' => true])
            ->addColumn('valid_until', 'date', ['null' => true])
            ->addIndex(['template_uid'], ['unique' => true])
            ->create();

    }
}