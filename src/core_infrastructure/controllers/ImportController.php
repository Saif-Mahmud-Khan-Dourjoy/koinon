<?php

namespace koinon\core_infrastructure\controllers;

use koinon\core_infrastructure\models\import\ImportedAbschluss;
use koinon\core_infrastructure\models\import\ImportedCourseType;
use koinon\core_infrastructure\views\imports\ImportAbschlussView;
use koinon\core_infrastructure\views\imports\ImportChairsView;
use koinon\core_infrastructure\views\imports\ImportCourseTypesView;
use koinon\core_infrastructure\views\imports\ImportDepartmentsView;
use koinon\core_infrastructure\views\imports\ImportSchoolsView;
use koinon\core_infrastructure\views\imports\ImportsOverviewView;
use koinon\lehrdeputat\model\CourseType;
use koinon\models\common\study_program\Abschluss;
use koinon\models\common\user\Chair;
use koinon\models\common\user\Department;
use koinon\models\common\user\School;
use koinon\models\common\user\UserType;
use koinon\models\portal\ImportedOrganization;

class ImportController
{
    public function index(string $action): void
    {
        global $base_url;
        match ($action) {
            'overview' => $this->overview(),
            'schools' => $this->schools(),
            'departments' => $this->departments(),
            'chairs' => $this->chairs(),
            'abschluss' => $this->abschluss(),
            'course_types' => $this->course_types(),
            default => redirect($base_url),
        };
    }

    private function overview(): void
    {
        ImportsOverviewView::render();
    }

    private function schools(): void
    {
        global /** @var UserType $current_user_type */
        $request, $base_url, $db, $current_user_type;
        if ($current_user_type->value < UserType::ITAdmin->value) {
            $_SESSION['error'] = vars('no_access');
            redirect($base_url);
        }
        // TUM school or institute (for life long learning)
        $organizations = ImportedOrganization::fromQuery('parent_num=1 AND (type_uid=30305 OR type_uid=29105)');
        $form = ImportSchoolsView::render($organizations);
        if (!$form->isFilled()) {
            return;
        }
        if (isset($request['db']['import_new_school'])) {
            foreach ($request['db']['import_new_school'] as $org_id) {
                $organization = $organizations[$org_id];
                School::new(
                    $organization->name_de,
                    $organization->name_de,
                    $organization->uid,
                    $organization->id,
                    '',
                );
            }
        }
        if (isset($request['db']['import_existing_school'])) {
            $columns = ['org_num', ...$request['db']['import_type']];
            foreach ($request['db']['import_existing_school'] as $org_id) {
                $data = [];
                $organization = $organizations[$org_id];
                foreach ($columns as $column) {
                    $data[] = match ($column) {
                        'org_num' => $organization->uid,
                        'org_id' => $organization->id,
                        'name' => $organization->name_de,
                        default => null,
                    };
                }
                $db->execute_query("UPDATE school_mgmt
                    SET " . join(',', array_map(fn ($column) => $column . '=?', $columns)) . "
                    WHERE org_num=?", [
                    ...$data,
                    $organization->uid
                ]);
            }
        }
        $_SESSION['success'] = vars('import_success');
        redirect($base_url);
    }

    private function departments(): void
    {
        global /** @var UserType $current_user_type */
        $request, $base_url, $db, $current_user_type;
        if ($current_user_type->value < UserType::Superadmin->value) {
            $_SESSION['error'] = vars('no_access');
            redirect($base_url);
        }
        $schools = School::userManagedSchools();
        $organizations = [];
        foreach ($schools as $school) {
            $organizations[$school->id] = ImportedOrganization::fromQuery("parent_num=? AND (type_uid=28567 OR type_uid=30306)", [$school->org_num]);
        }
        $form = ImportDepartmentsView::render($schools, $organizations);
        if (!$form->isFilled()) {
            return;
        }
        foreach ($schools as $school) {
            if (isset($request['db']['import_new_' . $school->id])) {
                foreach ($request['db']['import_new_' . $school->id] as $org_id) {
                    $organization = $organizations[$school->id][$org_id];
                    Department::new(
                        true,
                        $organization->uid,
                        $organization->name_de,
                        $organization->name_de,
                        $organization->id,
                        $school,
                    );
                }
            }
            if (isset($request['db']['import_existing_' . $school->id])) {
                $columns = ['tumonline', ...$request['db']['import_type']];
                foreach ($request['db']['import_existing_' . $school->id] as $org_id) {
                    $data = [];
                    $organization = $organizations[$school->id][$org_id];
                    foreach ($columns as $column) {
                        $data[] = match ($column) {
                            'tumonline' => $organization->uid,
                            'org_id' => $organization->id,
                            'title' => $organization->name_de,
                            default => null,
                        };
                    }
                    $db->execute_query("UPDATE department
                    SET " . join(',', array_map(fn ($column) => $column . '=?', $columns)) . "
                    WHERE tumonline=?", [
                        ...$data,
                        $organization->uid
                    ]);
                }
            }
        }
        $_SESSION['success'] = vars('import_success');
        redirect($base_url);
    }

    private function chairs(): void
    {
        global /** @var UserType $current_user_type */
        $request, $base_url, $db, $current_user_type;
        if ($current_user_type->value < UserType::Superadmin->value) {
            $_SESSION['error'] = vars('no_access');
            redirect($base_url);
        }
        $schools = School::userManagedSchools();
        /** @var Department[] $departments */
        $departments = [];
        foreach ($schools as $school) {
            foreach ($school->departments() as $department) {
                $departments[$department->id] = $department;
            }
        }
        $organizations = [];
        foreach ($departments as $department) {
            // chair, assosciate professorship( or institute (used by clinical departments):  OR type_uid=28717)
            $organizations[$department->id] = ImportedOrganization::fromQuery("parent_num=? AND (type_uid=28726 OR type_uid=28596)", [$department->org_num]);
        }
        $form = ImportChairsView::render($departments, $organizations);
        if (!$form->isFilled()) {
            return;
        }
        foreach ($departments as $department) {
            if (isset($request['db']['import_new_' . $department->id])) {
                foreach ($request['db']['import_new_' . $department->id] as $org_id) {
                    $organization = $organizations[$department->id][$org_id];
                    Chair::newShort(
                        $organization->uid,
                        $organization->id,
                        $department,
                        $organization->name_de,
                        $organization->name_de,
                    );
                }
            }
            if (isset($request['db']['import_existing_' . $department->id])) {
                $columns = ['tumonline_orgid', ...$request['db']['import_type']];
                foreach ($request['db']['import_existing_' . $department->id] as $org_id) {
                    $data = [];
                    $organization = $organizations[$department->id][$org_id];
                    foreach ($columns as $column) {
                        $data[] = match ($column) {
                            'tumonline_orgid' => $organization->uid,
                            'lrz' => $organization->id,
                            'name' => $organization->name_de,
                            default => null,
                        };
                    }
                    $db->execute_query("UPDATE lehrstuhl
                    SET " . join(',', array_map(fn ($column) => $column . '=?', $columns)) . "
                    WHERE tumonline_orgid=?", [
                        ...$data,
                        $organization->uid
                    ]);
                }
            }
        }
        $_SESSION['success'] = vars('import_success');
        redirect($base_url);
    }

    private function abschluss(): void
    {
        global /** @var UserType $current_user_type */
        $request, $base_url, $db, $current_user_type;
        if ($current_user_type->value < UserType::ITAdmin->value) {
            $_SESSION['error'] = vars('no_access');
            redirect($base_url);
        }
        $form = ImportAbschlussView::render();
        if (!$form->isFilled()) {
            return;
        }
        if (isset($request['db']['import_new_abschluss'])) {
            foreach ($request['db']['import_new_abschluss'] as $abschluss_id) {
                $abschluss = ImportedAbschluss::all()[$abschluss_id];
                Abschluss::create(
                    (int)$abschluss->key,
                    $abschluss->name_de,
                    'false',
                );
            }
        }
        if (isset($request['db']['import_existing_abschluss']) && isset($request['db']['import_type'])) {
            $columns = $request['db']['import_type'];
            foreach ($request['db']['import_existing_abschluss'] as $abschluss_id) {
                $data = [];
                $importedAbschluss = ImportedAbschluss::all()[$abschluss_id];
                foreach ($columns as $column) {
                    $data[] = match ($column) {
                        'ab_name' => $importedAbschluss->name_de,
                        default => null,
                    };
                }
                $db->execute_query("UPDATE abschluss_mgmt
                    SET " . join(',', array_map(fn ($column) => $column . '=?', $columns)) . "
                    WHERE abschlussid=?", [
                    ...$data,
                    $importedAbschluss->key
                ]);
            }
        }
        $_SESSION['success'] = vars('import_success');
        redirect($base_url);
    }

    private function course_types(): void
    {
        global /** @var UserType $current_user_type */
        $request, $base_url, $db, $current_user_type;
        if ($current_user_type->value < UserType::ITAdmin->value) {
            $_SESSION['error'] = vars('no_access');
            redirect($base_url);
        }
        $imported_course_types = array_unique(ImportedCourseType::all()); // basically just a copy, because all() is a reference
        foreach (CourseType::all() as $course_type) {
            $imported_course_types = array_filter(
                $imported_course_types,
                fn (ImportedCourseType $imported_course_type) => array_find(
                    $course_type->tumonline_keys,
                    fn ($key) => $imported_course_type->key === $key
                ) == null,
            );
        }

        $form = ImportCourseTypesView::render($imported_course_types);
        if (!$form->isFilled()) {
            return;
        }
        if (!isset($request['db']['import_new_course_type'])) {
            redirect($base_url);
        }
        foreach ($request['db']['import_new_course_type'] as $course_type_key) {
            CourseType::create(
                ImportedCourseType::all()[$course_type_key]->name_de,
                ImportedCourseType::all()[$course_type_key]->name_en,
                ImportedCourseType::all()[$course_type_key]->key,
                [ImportedCourseType::all()[$course_type_key]->key],
                "",
                1,
                ImportedCourseType::all()[$course_type_key]->key == 'EX' ? 2 : 1,
            );
        }
        redirect($base_url);
    }
}
