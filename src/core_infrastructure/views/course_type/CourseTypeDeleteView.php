<?php

namespace koinon\core_infrastructure\views\course_type;

use koinon\lehrdeputat\model\CourseType;
use PolyForm;

class CourseTypeDeleteView
{
    public static function render(CourseType $course_type): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo '<h1>' . vars('course_type') . '</h1>';

        echo '<h2>' . vars('delete') . '</h2>';

        $form->initialize($base_url . 'Loeschen/' . $course_type->id);
        $form->input_fixed(vars('course_type'), $course_type);
        $form->input_fixed(vars('definition'), $course_type->definition);
        $form->transact(vars('delete'), $base_url);
        return $form;

    }
}
