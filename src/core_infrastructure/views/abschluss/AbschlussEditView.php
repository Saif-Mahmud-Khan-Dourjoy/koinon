<?php

namespace koinon\core_infrastructure\views\abschluss;

use InputValidation;
use koinon\models\common\study_program\Abschluss;
use PolyForm;
use Radio;

class AbschlussEditView
{
    public static function render(Abschluss $abschluss): PolyForm
    {
        global $base_url;
        $abschluss_id_validation = function ($value) {
            if (!filter_var($value, FILTER_VALIDATE_INT) || intval($value) < 1) {
                return vars('total_cost_note');
            }
            return 0;
        };
        $abschluss_name_validation = function ($value) {
            if (strlen((string)$value) > 255) {
                return vars('form_error_append_5');
            }
            return 0;
        };

        $form = new PolyForm();
        echo '<h1>' . vars('abschlussid') . '</h1></br>';
        $form->initialize($base_url . 'Bearbeiten/' . $abschluss->id);
        $form->add((new InputValidation('abschluss_id'))
            ->setDefaultValue($abschluss->abschlussid)
            ->setRequired(true)
            ->setValidation($abschluss_id_validation));
        $form->add((new InputValidation('ab_name'))
            ->setDefaultValue($abschluss->name)
            ->setRequired(true)
            ->setValidation($abschluss_name_validation));
        $form->add((new Radio('exchange_prog', [0 => vars('no'), 1 => vars('yes')]))
            ->setDefaultValue($abschluss->exchange_prog)
            ->setRequired(true));
        $form->transact(vars('save'), $base_url);
        return $form;
    }
}
