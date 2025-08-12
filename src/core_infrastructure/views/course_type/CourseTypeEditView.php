<?php

namespace koinon\core_infrastructure\views\course_type;

use InputValidation;
use koinon\core_infrastructure\models\import\ImportedCourseType;
use koinon\lehrdeputat\model\CourseType;
use PolyForm;
use TextArea;

class CourseTypeEditView
{
    public static function render(CourseType $course_type): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo '<h1>' . vars('course_type') . '</h1></br>';
        $form->initialize($base_url . 'Bearbeiten/' . $course_type->id);
        $form->add((new InputValidation('title_de'))->setDefaultValue($course_type->name_de));
        $form->add((new InputValidation('title_en'))->setDefaultValue($course_type->name_en));
        $form->add((new InputValidation('shortname'))->setDefaultValue($course_type->shortname));
        $form->checkbox('tumonline_keys', array_map(
            fn (ImportedCourseType $imported_course_type) => $imported_course_type,
            ImportedCourseType::all()
        ), $course_type->tumonline_keys);
        $form->add(
            (new InputValidation('additional_tumonline_keys'))
            ->setHelpText(vars('additional_tumonline_keys_help'))
            ->setDefaultValue(join(
                ",",
                array_filter(
                    $course_type->tumonline_keys,
                    fn ($key) => (ImportedCourseType::all()[$key] ?? null) == null
                )
            ))
        );
        $form->add((new TextArea('description'))->setDefaultValue($course_type->definition));
        $validate_number = fn ($value) => is_numeric($value) ? 0 : 1;
        $form->add((new InputValidation('faktor'))->setValidation($validate_number)->setDefaultValue($course_type->faktor));
        $form->transact(vars('save'), $base_url);
        return $form;
    }
}
