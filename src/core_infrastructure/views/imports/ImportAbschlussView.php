<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\core_infrastructure\models\import\ImportedAbschluss;
use koinon\models\common\study_program\Abschluss;
use PolyForm;

class ImportAbschlussView
{
    public static function render(): PolyForm
    {
        global $base_url;
        $abschluss_keys = array_map(fn ($abschluss) => $abschluss->abschlussid, Abschluss::all());
        $form = new PolyForm();
        $form->initialize($base_url . 'Abschluss');
        echo '<h1>TUM ' . vars('abschluss') . ' Import</h1>';
        $existing_abschluss = array_filter(
            ImportedAbschluss::all(),
            function (ImportedAbschluss $imported_abschluss) {
                $abschluss = array_find(
                    Abschluss::all(),
                    fn (Abschluss $abschluss) => $abschluss->abschlussid == intval($imported_abschluss->key)
                );
                if (!$abschluss) {
                    return false;
                }
                return $abschluss->name != $imported_abschluss->name_de;
            }
        );
        if (count($existing_abschluss) > 0) {
            echo '<h2>' . vars('update_existing_abschluss') . '</h2>';
            echo '<h3>' . vars('choose_import_data') . '</h3>';
            $form->checkbox('import_type', ['ab_name' => 'Name'], [
                'ab_name' => true,
            ]);
            echo '<h3>' . vars('choose_abschluss') . '</h3>';
            $form->checkbox(
                'import_existing_abschluss',
                array_map(function (ImportedAbschluss $imported_abschluss) {
                    $changes = [];
                    $abschluss = array_find(
                        Abschluss::all(),
                        fn (Abschluss $abschluss) => $abschluss->abschlussid == intval($imported_abschluss->key)
                    );
                    assert($abschluss != null);
                    if ($abschluss->name != $imported_abschluss->name_de) {
                        $changes[] = vars('title') . ' -> ' . $imported_abschluss->name_de;
                    }
                    return $abschluss . ' (' . join(', ', $changes) . ')';
                }, $existing_abschluss),
                array_map(fn ($org) => true, $existing_abschluss),
                check_all: true
            );
        }
        $new_abschluss = array_filter(
            ImportedAbschluss::all(),
            fn (ImportedAbschluss $importedAbschluss) => !in_array($importedAbschluss->key, $abschluss_keys)
        );
        if (count($new_abschluss) > 0) {
            echo '<h2>' . vars('import_new_abschluss') . '</h2>';
            echo '<p>' . vars('import_all_data') . '</p>';
            $form->checkbox(
                'import_new_abschluss',
                $new_abschluss,
                check_all: true
            );
        }
        if (count($existing_abschluss) == 0 && count($new_abschluss) == 0) {
            echo '<p>' . vars('nothing_to_import') . '</p>';
        }
        $form->transact(vars('import'), $base_url);
        return $form;
    }
}
