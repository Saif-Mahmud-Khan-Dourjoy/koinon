<?php

namespace koinon\core_infrastructure\views\imports;

use koinon\models\common\user\Department;
use koinon\models\portal\ImportedOrganization;
use PolyForm;

class ImportChairsView
{
    /**
     * @param array<int, Department> $departments
     * @param array<int,array<ImportedOrganization>> $organizations
     * @return PolyForm
     */
    public static function render(array $departments, array $organizations): PolyForm
    {
        global $base_url;
        $form = new PolyForm();
        $form->initialize($base_url . 'Lehrstuehle');
        echo '<h1>TUM ' . vars('chair') . ' Import</h1>';
        $existing_chair_orgs = [];
        foreach ($departments as $department) {
            $department_existing_charis_orgs = array_filter(
                (array)$organizations[$department->id],
                function (ImportedOrganization $organization) use ($department) {
                    $chair = array_find($department->chairs(), fn ($department) => $department->org_num == $organization->uid);
                    if ($chair == null) {
                        return false;
                    }
                    return $chair->org_id != $organization->id || $chair->name != $organization->name_de;
                }
            );
            if (count($department_existing_charis_orgs) > 0) {
                $existing_chair_orgs[$department->id] = $department_existing_charis_orgs;
            }
        }
        if (count($existing_chair_orgs) > 0) {
            echo '<h2>' . vars('update_existing_chair') . '</h2>';
            echo '<h3>' . vars('choose_import_data') . '</h3>';
            $form->checkbox(
                'import_type',
                ['name' => vars('name'), 'lrz' => vars('org_id')],
                [
                'title' => true, 'org_id' => true,
            ],
            );
            echo '<h3>' . vars('choose_chair') . '</h3>';
            foreach ($existing_chair_orgs as $department_id => $orgs) {
                $department = $departments[$department_id];
                $form->checkbox(
                    'import_existing_' . $department->id,
                    array_map(function ($organization) use ($department) {
                        $changes = [];
                        $chair = array_find($department->chairs(), fn ($department) => $department->org_num == $organization->uid);
                        assert($chair != null);
                        if ($chair->name != $organization->name_de) {
                            $changes[] = vars('title') . ' -> ' . $organization->name_de;
                        }
                        if ($chair->org_id != $organization->id) {
                            $changes[] = vars('org_id') . ' -> ' . $organization->id;
                        }
                        return $chair->name . ' (' . join(', ', $changes) . ')';
                    }, $orgs),
                    display_title: $department->title,
                    check_all: true
                );
            }
        }
        $new_chair_orgs = [];
        foreach ($departments as $department) {
            $chair_uids = array_map(fn ($chair) => $chair->org_num, $department->chairs());
            $school_new_chair_orgs = array_filter(
                $organizations[$department->id],
                fn ($organization) => !in_array($organization->uid, $chair_uids),
            );
            if (count($school_new_chair_orgs) > 0) {
                $new_chair_orgs[$department->id] = $school_new_chair_orgs;
            }
        }
        if (count($new_chair_orgs) > 0) {
            echo '<h2>' . vars('import_new_chair') . '</h2>';
            echo '<p>' . vars('import_all_data') . '</p>';
            foreach ($new_chair_orgs as $department_ids => $orgs) {
                $department = $departments[$department_ids];
                $form->checkbox(
                    'import_new_' . $department->id,
                    array_map(fn ($org) => $org->name_de, $orgs),
                    display_title: $department->title,
                    check_all: true,
                );
            }
        }
        if (count($existing_chair_orgs) == 0 && count($new_chair_orgs) == 0) {
            echo '<p>' . vars('nothing_to_import') . '</p>';
        }
        $form->transact(vars('import'), $base_url);
        return $form;
    }
}
