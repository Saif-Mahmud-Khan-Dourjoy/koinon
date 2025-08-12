<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\core_infrastructure\models\import\ImportedCourseType;
use PolyForm;

class ImportCourseTypesView
{
    /**
     * @param \koinon\core_infrastructure\models\import\ImportedCourseType[] $imported_course_types
     * @return PolyForm
     */
    public static function render(array $imported_course_types): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Kursarten');


        echo '<h1>TUM ' . vars('course_type') . ' Import</h1>';
        echo '<p>' . vars('course_type_import_description') . '</p>';
        if (count($imported_course_types) > 0) {
            echo '<h2>' . vars('import_new_course_type') . '</h2>';
            $form->checkbox(
                'import_new_course_type',
                array_map(fn (ImportedCourseType $imported_course_type) => $imported_course_type, $imported_course_types),
                check_all: true
            );
        } else {
            echo '<p>' . vars('nothing_to_import') . '</p>';
        }
        $form->transact(vars('import'), $base_url);
        return $form;
    }
}
