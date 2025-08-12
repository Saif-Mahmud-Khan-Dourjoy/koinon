<?php

namespace koinon\core_infrastructure\views;

use FormField;
use koinon\models\common\user\School;
use PolyForm;

class SchoolManagmentView
{
    /**
     * Render the school deletion confirmation view.
     *
     * @param School $school The school to delete
     * @param string $urlLang Language segment of the URL (e.g. /en/)
     * @param string $fileUrl Current file URL for form submission
     * @param int $deleteId ID param in the delete URL (?del=...)
     */
    public static function renderDelete(PolyForm $form, School $school, string $urlLang, string $fileUrl, int $deleteId): void
    {
        echo '<h1>' . htmlspecialchars((string) vars('new_school')) . '</h1>';
        echo '<h2>' . htmlspecialchars((string) vars('delete')) . '</h2>';


        $form->initialize($urlLang . $fileUrl . '?del=' . $deleteId, 'submit');

        $form->input_fixed(vars('name'), htmlspecialchars($school->name));
        $form->input_fixed(vars('abbreviation'), htmlspecialchars($school->abbreviation));
        $form->input_fixed(vars('org_id'), htmlspecialchars($school->org_id));
        $form->input_fixed(vars('org_num'), (string) $school->org_num);
        $form->input_fixed(vars('email'), htmlspecialchars($school->email));

        $form->transact(vars('delete'), $urlLang . $fileUrl);
    }

    /**
     * Render the edit/new school form using the provided PolyForm instance.
     *
     * @param PolyForm $edit_school The PolyForm instance to configure and render.
     * @param array<string, array<string,string|int|null>> $request Request data containing form field values and identifiers.
     * @param string $urlLang URL language prefix (e.g. "/en/").
     * @param string $fileUrl Base URL for form submission.
     *
     * @return PolyForm The configured PolyForm instance.
     */
    public static function renderEdit(
        PolyForm $edit_school,
        array $request,
        string $urlLang,
        string $fileUrl
    ): PolyForm {

        $editId = $request['get']['edit'] ?? null;
        if (!empty($editId) && is_string($editId)) {
            echo '<h1>' . htmlspecialchars((string) vars('edit_school')) . '</h1>';
            echo '<h2>' . htmlspecialchars((string) vars('edit')) . '</h2>';
        } else {
            echo '<h1>' . htmlspecialchars((string) vars('new_school')) . '</h1>';
            echo '<h2>' . htmlspecialchars((string) vars('add_school')) . '</h2>';
        }

        echo '<br><br><br><br>';

        $actionUrl = $urlLang . $fileUrl;
        if (is_string($editId) && $editId !== '') {
            $actionUrl .= '?edit=' . rawurlencode($editId);
        } else {
            $actionUrl .= '?edit';
        }
        $edit_school->initialize($actionUrl);

        $edit_school->add(
            (new FormField('name'))
                ->setDefaultValue(isset($request['db']['name']) ? (string)$request['db']['name'] : '')
                ->setRequired(true)->setMandatory(true)
        );

        $edit_school->add(
            (new FormField('abbreviation'))
                ->setDefaultValue(isset($request['db']['abbreviation']) ? (string)$request['db']['abbreviation'] : '')
                ->setRequired(true)->setMandatory(true)
        );
        $org_id_validation = fn ($value) => (strlen((string)$value) != 7) ? vars('org_id_validation_error') : 0;
        $edit_school->add(
            (new FormField('org_id'))
                ->setDefaultValue(isset($request['db']['org_id']) ? (string)$request['db']['org_id'] : '')
                ->setValidation($org_id_validation)->setMandatory(true)
        );
        $org_num_kennzahl_validation = function ($value) {
            $value = empty($value) ? 0 : (int)$value;
            if ($value < 1) {
                return vars('org_num_validation_error');
            } else {
                return 0;
            }
        };
        $edit_school->add(
            (new FormField('org_num'))
                ->setDefaultValue(isset($request['db']['org_num']) ? (string)$request['db']['org_num'] : '')
                ->setValidation($org_num_kennzahl_validation)->setMandatory(true)
        );

        $tumEmailValidator = static function (mixed $data): string|int {
            $email = (string)$data;
            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\z/", $email) === 1) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };

        $edit_school->add(
            (new FormField('email'))
                ->setDefaultValue(isset($request['db']['email']) ? (string)$request['db']['email'] : '')
                ->setRequired(true)
                ->setValidation(static function (mixed $value) use ($tumEmailValidator): string|int {
                    $email = (string)$value;
                    if (!valid_email($email)) {
                        return 'Please provide a valid email.';
                    }
                    return $tumEmailValidator($email);
                })->setMandatory(true)
        );

        $edit_school->transact(vars('submit'), $urlLang . $fileUrl);

        return $edit_school;
    }

    /**
     * Renders the list of schools with options to edit and delete.
     *
     * @param array<int, School> $schools List of active school objects.
     * @param string $urlLang Language-specific URL prefix (e.g. "/en/").
     * @param string $fileUrl URL path to the current file/controller.
     * @param string $urlFtp Filesystem path to shared template files.
     *
     * @return void
     */
    public static function index(
        array $schools,
        string $urlLang,
        string $fileUrl,
        string $urlFtp
    ): void {
        require_once $urlFtp . 'templates/top.php';

        echo '<h1>' . htmlspecialchars((string) vars('schools_title')) . '</h1>';
        echo '<p>' . htmlspecialchars((string) vars('schools_content')) . '</p>';

        echo '<div><a href="' . htmlspecialchars($urlLang . $fileUrl . '?edit') . '" class="btn btn-primary me-2">'
            . '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '
            . htmlspecialchars((string) vars('new_school')) . '</a></div><br>';

        echo '<table class="table table-striped sortableTable">';
        $tableHeaders = ['text', 'text', 'text', 'text', 'text'];
        tableSorter($tableHeaders);

        echo '<thead><tr>'
            . '<th class="sortable">' . htmlspecialchars((string) vars('Name')) . '</th>'
            . '<th class="sortable">' . htmlspecialchars((string) vars('abbreviation')) . '</th>'
            . '<th class="sortable">' . htmlspecialchars((string) vars('org_num')) . '</th>'
            . '<th class="sortable">' . htmlspecialchars((string) vars('org_id')) . '</th>'
            . '<th>' . htmlspecialchars((string) vars('actions')) . '</th>'
            . '</tr></thead>';

        foreach ($schools as $school) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($school->name) . '</td>';
            echo '<td>' . htmlspecialchars($school->abbreviation) . '</td>';
            echo '<td>' . htmlspecialchars((string) $school->org_num) . '</td>';
            echo '<td>' . htmlspecialchars($school->org_id) . '</td>';
            echo '<td>';
            echo '<a href="' . htmlspecialchars($urlLang . $fileUrl . '?edit=' . $school->id) . '" class="btn btn-primary">'
                . '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '
                . htmlspecialchars((string) vars('edit')) . '</a> ';
            echo '<a href="' . htmlspecialchars($urlLang . $fileUrl . '?del=' . $school->id) . '" class="btn btn-danger">'
                . '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '
                . htmlspecialchars((string) vars('delete')) . '</a>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</table>';

        echo '<p><a href="' . htmlspecialchars($urlLang . 'Administration/Dashboard') . '" class="btn btn-secondary">'
            . htmlspecialchars((string) vars('back')) . '</a></p>';

        require_once $urlFtp . 'templates/bottom.php';
    }

}
