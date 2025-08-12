<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CourseLehrveranstaltungen extends AbstractMigration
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
        // Create course__lehrveranstaltungen table
        $this->table('source__course_lehrveranstaltungen')
            ->addColumn('course_uid', 'integer')  // Unique identifier of the resource
            ->addColumn('blocked', 'boolean')  // Blocked status
            ->addColumn('elearning_event_type_key', 'string', ['limit' => 255, 'null' => true])  // E-learning event type key
            ->addColumn('course_classification_key', 'string', ['limit' => 255, 'null' => true])  // Course classification key
            ->addColumn('course_code', 'string', ['limit' => 255, 'null' => true])  // Course code
            ->addColumn('course_identity_code_uid', 'string', ['limit' => 255, 'null' => true])  // Course identity code UID
            ->addColumn('course_type_key', 'string', ['limit' => 255, 'null' => true])  // Course type key
            ->addColumn('credits', 'double', ['null' => true])  // Credits
            ->addColumn('instruction_languages', 'string', ['limit' => 1024, 'null' => true])  // Instruction languages
            ->addColumn('main_language_of_instruction', 'string', ['limit' => 255, 'null' => true])  // Main language of instruction
            ->addColumn('organisation_uid', 'string', ['limit' => 255, 'null' => true, 'default' => null])  // Organisation UID
            ->addColumn('registration_config_type_de', 'string', ['limit' => 512, 'null' => true])  // Registration configuration type (DE)
            ->addColumn('registration_config_type_en', 'string', ['limit' => 512, 'null' => true])  // Registration configuration type (DE)
            ->addColumn('semester_hours', 'double', ['null' => true])  // Semester hours
            ->addColumn('teaching_units', 'integer', ['null' => true])  // Teaching units
            ->addColumn('semester_key', 'string', ['limit' => 255, 'null' => true])  // Semester key
            ->addColumn('title_de', 'string', ['limit' => 512, 'null' => true])  // Title (DE)
            ->addColumn('title_en', 'string', ['limit' => 512, 'null' => true])  // Title (EN)
            ->addIndex(['course_uid'], ['unique' => true])  // Ensure course_uid is unique
            ->create();

        $this->table('source__course_category_service')
            ->addColumn('category_uid', 'string', ['limit' => 255])  // Unique category identifier
            ->addColumn('category_internal', 'boolean')  // Internal category status
            ->addColumn('category_key', 'string', ['limit' => 255])  // Category key (e.g., elearning)
            ->addColumn('category_name_de', 'string', ['limit' => 255, 'null' => true])  // Category name in German
            ->addColumn('category_name_en', 'string', ['limit' => 255, 'null' => true])  // Category name in English
            ->addColumn('element_uid', 'string', ['limit' => 255])  // Unique element identifier within the category
            ->addColumn('element_key', 'string', ['limit' => 255])  // Element key (e.g., keinmoodle)
            ->addColumn('element_name_de', 'string', ['limit' => 255, 'null' => true])  // Element name in German
            ->addColumn('element_name_en', 'string', ['limit' => 255, 'null' => true])  // Element name in English
            ->addIndex(['category_uid', 'element_uid'], ['unique' => true])  // Composite index for unique category and element combination
            ->create();  // Create the table


        $this->table('source__course_groups_service')
            ->addColumn('course_uid', 'integer')
            ->addColumn('group_uid', 'integer')
            ->addColumn('group_name_de', 'string', ['limit' => 255])  // Group name in German
            ->addColumn('group_name_en', 'string', ['limit' => 255])  // Group name in English
            ->addColumn('registration_procedure_uid', 'string', ['limit' => 255])  // Registration procedure UID
            ->addColumn('standard_group', 'boolean', ['default' => true])  // Standard group flag
            ->addColumn('event_uid', 'string', ['limit' => 255])  // Event UID
            ->addColumn('event_start', 'datetime')  // Event start time
            ->addColumn('event_end', 'datetime')  // Event end time
            ->addColumn('event_type_de', 'string', ['limit' => 255])  // Event type in German
            ->addColumn('event_type_en', 'string', ['limit' => 255])  // Event type in English
            ->addColumn('status_type_de', 'string', ['limit' => 255])  // Status type in German
            ->addColumn('status_type_en', 'string', ['limit' => 255])  // Status type in English
            ->addColumn('de_registration', 'datetime')  // De-registration date and time
            ->addColumn('registration_start', 'datetime')  // Registration start date and time
            ->addColumn('registration_end', 'datetime')  // Registration end date and time
            ->addColumn('min_number_of_participants', 'integer')  // Minimum number of participants
            ->addColumn('max_number_of_participants', 'integer')  // Maximum number of participants
            ->addIndex(['course_uid','group_uid', 'event_uid'], ['unique' => true])
            ->create();  // Create the table


        $this->table('source__course_category_element_key', ['id' => false, 'primary_key' => ['course_uid']])
            ->addColumn('course_uid', 'integer', ['null' => false])
            ->addColumn('category_element_keys', 'string', ['limit' => 255])
            ->create();


        $this->table('source__course_types')
            ->addColumn('course_type_key', 'string', ['limit' => 255])  // Unique identifier for course type
            ->addColumn('course_type_name_de', 'string', ['limit' => 255])  // Name in German
            ->addColumn('course_type_name_en', 'string', ['limit' => 255])  // Name in English
            ->addColumn('parent_key', 'string', ['limit' => 255])  // Parent key
            ->addColumn('short_name_de', 'string', ['limit' => 255])  // Short name in German
            ->addColumn('short_name_en', 'string', ['limit' => 255])  // Short name in English
            ->addColumn('active', 'boolean', ['default' => false])  // Active status
            ->addIndex(['course_type_key'], ['unique' => true])  // Ensure unique course type key
            ->create();  // Create the table

        $this->table('source__course_classifications')
            ->addColumn('key', 'string', ['limit' => 255])  // Unique identifier for the course type
            ->addColumn('name_de', 'string', ['limit' => 255])  // Name in German
            ->addColumn('name_en', 'string', ['limit' => 255])  // Name in English
            ->addColumn('active', 'boolean', ['default' => null])  // Active status (true/false)
            ->addIndex(['key'], ['unique' => true])  // Ensure the course_type_key is unique
            ->create();  // Create the table

        $this->table('source__course_lectureship_functions')
            ->addColumn('key', 'string', ['limit' => 255])  // Unique identifier for the course type
            ->addColumn('name_de', 'string', ['limit' => 255])  // Name in German
            ->addColumn('name_en', 'string', ['limit' => 255])  // Name in English
            ->addIndex(['key'], ['unique' => true])  // Ensure the course_type_key is unique
            ->create();  // Create the table

        $this->table('source__course_lectureship_data')
            ->addColumn('lectureship_uid', 'string', ['limit' => 255])  // Unique identifier for the entry
            ->addColumn('course_uid', 'string', ['limit' => 255])  // Course UID
            ->addColumn('function_key', 'string', ['limit' => 255])  // Function key (LECTURER, SUPERVISOR, etc.)
            ->addColumn('person_uid', 'string', ['limit' => 255])  // Person UID
            ->addColumn('group_uid', 'string', ['limit' => 255, 'null' => true])  // Group UID (nullable)
            ->addColumn('lectureship_type', 'string', ['limit' => 255, 'null' => true])  // Lectureship type (Lehre, Orga, etc.)
            ->addColumn('teaching_units', 'integer', ['null' => true])  // Teaching units
            ->addColumn('semester_hours', 'integer', ['null' => true])  // Semester hours
            ->addIndex(['lectureship_uid'], ['unique' => true])  // Ensure each entry is unique by lectureship_uid
            ->create();  // Create the table

    }
}
