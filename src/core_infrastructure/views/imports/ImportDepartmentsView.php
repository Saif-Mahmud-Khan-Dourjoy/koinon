<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\models\common\user\School;
use koinon\models\portal\ImportedOrganization;
use PolyForm;

class ImportDepartmentsView
{
    /**
     * @param School[] $schools
     * @param ImportedOrganization $organizations
     * @return PolyForm
     */
    public static function render(array $schools, array $organizations): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Departments');
        echo '<h1>TUM Department Import</h1>';
        $existing_department_orgs = [];
        foreach ($schools as $school) {
            $school_existing_department_orgs = array_filter(
                $organizations[$school->id],
                function (ImportedOrganization $organization) use ($school) {
                    $department = array_find($school->departments(), fn ($department) => $department->org_num == $organization->uid);
                    if ($department == null) {
                        return false;
                    }
                    return $department->org_id != $organization->id || $department->title != $organization->name_de;
                }
            );
            if (count($school_existing_department_orgs) > 0) {
                $existing_department_orgs[$school->id] = $school_existing_department_orgs;
            }
        }
        if (count($existing_department_orgs) > 0) {
            echo '<h2>' . vars('update_existing_department') . '</h2>';
            echo '<h3>' . vars('choose_import_data') . '</h3>';
            $form->checkbox('import_type', ['title' => vars('name'), 'org_id' => vars('org_id')], [
                'title' => true, 'org_id' => true,
            ]);
            echo '<h3>' . vars('choose_department') . '</h3>';
            foreach ($existing_department_orgs as $school_id => $orgs) {
                $school = $schools[$school_id];
                $form->checkbox(
                    'import_existing_' . $school->id,
                    array_map(function ($organization) use ($school) {
                        $changes = [];
                        $department = array_find($school->departments(), fn ($department) => $department->org_num == $organization->uid);
                        assert($department != null);
                        if ($department->title != $organization->name_de) {
                            $changes[] = vars('title') . ' -> ' . $organization->name_de;
                        }
                        if ($department->org_id != $organization->id) {
                            $changes[] = vars('org_id') . ' -> ' . $organization->id;
                        }
                        return $department->title . ' (' . join(', ', $changes) . ')';
                    }, $orgs),
                    display_title: $school->name,
                    check_all: true,
                );
            }
        }
        $new_department_orgs = [];
        foreach ($schools as $school) {
            $department_uids = array_map(fn ($department) => $department->org_num, $school->departments());
            $school_new_department_orgs = array_filter(
                $organizations[$school->id],
                fn ($organization) => !in_array($organization->uid, $department_uids),
            );
            if (count($school_new_department_orgs) > 0) {
                $new_department_orgs[$school->id] = $school_new_department_orgs;
            }
        }
        if (count($new_department_orgs) > 0) {
            echo '<h2>' . vars('import_new_department') . '</h2>';
            echo '<p>' . vars('import_all_data') . '</p>';
            foreach ($new_department_orgs as $school_id => $orgs) {
                $school = $schools[$school_id];
                $form->checkbox(
                    'import_new_' . $school->id,
                    array_map(fn ($org) => $org->name_de, $orgs),
                    display_title: $school->name,
                    check_all: true,
                );
            }
        }
        if (count($existing_department_orgs) == 0 && count($new_department_orgs) == 0) {
            echo '<p>' . vars('nothing_to_import') . '</p>';
        }
        $form->transact(vars('import'), $base_url);
        return $form;
    }
}
