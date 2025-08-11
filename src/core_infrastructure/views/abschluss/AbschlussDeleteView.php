<?php

namespace koinon\core_infrastructure\views\abschluss;

use koinon\models\common\study_program\Abschluss;
use PolyForm;

class AbschlussDeleteView
{
    /**
     * @param Abschluss|null $abschluss
     * @return PolyForm
     */
    public static function render(?Abschluss $abschluss): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        echo '<h1>' . vars('degree_settings') . '</h1>';

        echo '<h2>' . vars('delete') . '</h2>';

        $form->initialize($base_url . 'Loeschen/' . $abschluss->id);
        $form->input_fixed(vars('abschluss'), $abschluss->name);
        $form->input_fixed(vars('abschlussid'), $abschluss->abschlussid);
        $form->input_fixed(vars('exchange_prog'), $abschluss->exchange_prog ? vars('yes') : vars('no'));
        $form->transact(vars('delete'), $base_url);
        return $form;
    }
}
