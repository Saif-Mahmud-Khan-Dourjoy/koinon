<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\models\common\user\School;
use koinon\models\portal\ImportedOrganization;
use PolyForm;

class ImportSchoolsView
{
    /**
     * @param ImportedOrganization[] $imported_organizations
     * @return PolyForm
     */
    public static function render(array $imported_organizations): PolyForm
    {
        global $base_url;
        $school_uids = array_map(fn ($school) => $school->org_num, School::all());
        $form = new PolyForm();
        $form->initialize($base_url . 'Schools');
        echo '<h1>TUM School Import</h1>';
        $existing_school_orgs = array_filter(
            $imported_organizations,
            function (ImportedOrganization $organization) {
                $school = array_find(School::all(), fn ($school) => $school->org_num == $organization->uid);
                if ($school == null) {
                    return false;
                }
                return $school->org_id != $organization->id || $school->name != $organization->name_de;
            }
        );
        if (count($existing_school_orgs) > 0) {
            echo '<h2>' . vars('update_existing_school') . '</h2>';
            echo '<h3>' . vars('choose_import_data') . '</h3>';
            $form->checkbox('import_type', ['name' => 'Name', 'org_id' => 'Organisations-ID'], [
                'name' => true, 'org_id' => true,
            ]);
            echo '<h3>' . vars('choose_school') . '</h3>';
            $form->checkbox(
                'import_existing_school',
                array_map(function ($organization) {
                    $changes = [];
                    $school = array_find(School::all(), fn ($school) => $school->org_num == $organization->uid);
                    assert($school != null);
                    if ($school->name != $organization->name_de) {
                        $changes[] = vars('title') . ' -> ' . $organization->name_de;
                    }
                    if ($school->org_id != $organization->id) {
                        $changes[] = vars('org_id') . ' -> ' . $organization->id;
                    }
                    return $school->name . ' (' . join(', ', $changes) . ')';
                }, $existing_school_orgs),
                array_map(fn ($org) => true, $existing_school_orgs)
            );
        }
        $new_school_orgs = array_filter($imported_organizations, fn ($org) => !in_array($org->uid, $school_uids));
        if (count($new_school_orgs) > 0) {
            echo '<h2>' . vars('import_new_school') . '</h2>';
            echo '<p>' . vars('import_all_data') . '</p>';
            $form->checkbox('import_new_school', array_map(fn ($org) => $org->name_de, $new_school_orgs));
        }
        if (count($existing_school_orgs) == 0 && count($new_school_orgs) == 0) {
            echo '<p>' . vars('nothing_to_import') . '</p>';
        }
        $form->transact(vars('import'), $base_url);
        return $form;
    }
}
