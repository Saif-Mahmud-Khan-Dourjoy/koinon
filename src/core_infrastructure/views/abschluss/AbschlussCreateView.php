<?php

namespace koinon\core_infrastructure\views\abschluss;

use InputValidation;
use PolyForm;
use Radio;

class AbschlussCreateView
{
    public static function render(): PolyForm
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
        $form->initialize($base_url . 'Neu/');
        $form->add((new InputValidation('abschluss_id'))
            ->setRequired(true)
            ->setValidation($abschluss_id_validation));
        $form->add((new InputValidation('ab_name'))
            ->setRequired(true)
            ->setValidation($abschluss_name_validation));
        $form->add((new Radio('exchange_prog', [0 => vars('no'), 1 => vars('yes')]))
            ->setRequired(true));
        $form->transact(vars('save'), $base_url);
        return $form;
    }
}
