<?php

namespace koinon\core_infrastructure\views;

use FormField;
use PolyForm;

class ContactManagementView
{
    public string $file_url;
    public string $url_lang;

    public function __construct()
    {
        global $url_lang, $file_url;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }

    /**
     * @param string[] $options
     * @param string $id
     * @param string $urlparam
     * @param int $size
     * @param string|null $allowAll
     * @param string $add_classes
     * @return void
     */
    public function printSelect(array $options, string $id, string $urlparam, int $size, string $allowAll = null, string $add_classes = ''): void
    {
        global $request;

        echo '<div class="col-md-' . $size . '">';
        echo '<select id="' . $id . '" name="' . $id . '" class="form-select form-select-sm' . $add_classes . '" onchange="window.location.href=\'?' . $urlparam . '=\' + this.options[this.selectedIndex].value">';
        if ($allowAll) {
            echo '<option value="0">' . $allowAll . '</option>';
        }
        foreach ($options as $key => $title) {
            echo '<option value="' . $key . '"';
            if ($key == $request['sess']['view_' . $urlparam]) {
                echo ' selected';
            }
            echo '>' . $title . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }

    /**
     * @param string[] $schools
     */
    public function renderFilterBar(array $schools): void
    {
        global $request;

        echo '<div class="card">';
        echo '<div class="card-header text-center"><b>Filter</b></div>';
        echo '<div class="card-body">';
        echo '<form class="row g-3 justify-content-center" method="get">';

        $this->printSelect($schools, 'school', 'school', 3);

        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    public function renderTitle(): void
    {
        echo '<h1>' . vars('contact_mgmt') . '</h1>';
        echo '<p>' . vars('contact_mgmt_text') . '</p>';
    }

    /**
     * @param array<int , string> $schools
     * @param array<int, string> $positions
     * @param int $school_id
     * @param array<int, array<string, string|int>> $school_contacts
     * @return void
     */
    public function renderTable(array $schools, array $positions, int $school_id, array $school_contacts): void
    {
        global $request;

        echo '<br>';

        echo '<h4>' . $schools[$school_id] . '</h4>';
        echo '<table class="table table-striped sortableTable">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Position DE/EN</th>';
        echo '<th>' . vars('email') . '</th>';
        echo '<th>' . vars('action') . '</th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';

        foreach ($positions as $role_id => $position_name) {
            // Check if data exists for the current position in the database
            if (isset($school_contacts[$role_id])) {
                echo '<tr>';
                echo '<td>' . $position_name . '</td>';
                echo '<td>' . $school_contacts[$role_id]['email'] . '</td>';
                echo '<td>';

                echo '<a href="' . $this->url_lang . $this->file_url . 'edit/' . $role_id . '/' . $school_id . '" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a>';
                echo '</td>';
                echo '</tr>';
            } else {
                echo '<tr>';
                echo '<td>' . $position_name . '</td>';
                echo '<td></td>';
                echo '<td>';
                echo '<a href="' . $this->url_lang . $this->file_url . 'add/' . $role_id . '/' . $school_id . '" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add') . '</a>';
                echo '</td>';
                echo '</tr>';
            }
        }
        echo '</tbody>';
        echo '</table>';

    }

    /**
     * @param string $action
     * @param bool $edit_mode
     * @param string $email
     * @param int $position_id
     * @param int $school_id
     * @param array<int, string> $positions
     * @param array<int , string> $schools
     * @return PolyForm
     */
    public function renderForm(string $action, bool $edit_mode, string $email, int $position_id, int $school_id, array $positions, array $schools): PolyForm
    {
        global $config, $request;

        $validate_mail = function ($data, $name) {
            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\Z/", (string)$data)) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };

        $form = new PolyForm();
        $form->initialize($this->url_lang . $this->file_url . $action . '/' . $position_id . '/' . $school_id, method: 'post');

        echo '<h2>' . ($edit_mode ? 'Edit' : 'Add') . ' ' . $schools[$school_id] . ' contact</h2>';
        echo '<h2> </h2>';

        $emailField = new FormField('email');
        $emailField->setDefaultValue($email)
            ->setValidation($validate_mail)
            ->setRequired(true);

        $form->add($emailField);
        $form->input_fixed(vars('category'), $positions[$position_id]);
        $form->input_fixed(vars('school'), $schools[$school_id]);
        $form->transact(vars($edit_mode ? 'edit' : 'submit'), $this->url_lang . $this->file_url);

        return $form;
    }
}
