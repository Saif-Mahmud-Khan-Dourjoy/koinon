<?php

namespace koinon\core_infrastructure\views\course_type;

use InputValidation;
use koinon\core_infrastructure\models\import\ImportedCourseType;
use PolyForm;
use TextArea;

class CourseTypeCreateView
{
    public static function render(): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo '<h1>' . vars('course_type') . '</h1></br>';
        $form->initialize($base_url . 'Neu/');
        $form->add((new InputValidation('title_de')));
        $form->add((new InputValidation('title_en')));
        $form->add((new InputValidation('shortname')));
        $form->checkbox('tumonline_keys', array_map(
            fn (ImportedCourseType $imported_course_type) => $imported_course_type,
            ImportedCourseType::all()
        ));
        $form->add((new InputValidation('additional_tumonline_keys'))->setHelpText(vars('additional_tumonline_keys_help')));
        $form->add((new TextArea('description')));
        $validate_number = fn ($value) => is_numeric($value) ? 0 : 1;
        $form->add((new InputValidation('faktor'))->setValidation($validate_number));
        $form->transact(vars('save'), $base_url);
        return $form;
    }
}
