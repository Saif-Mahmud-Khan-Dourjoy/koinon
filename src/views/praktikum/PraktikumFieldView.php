<?php

class PraktikumFieldView
{
    public function renderNewField(string $actionUrl, string $cancelUrl, array $fieldData, callable $validation): PolyForm
    {
        $add_ab = new PolyForm();
        echo '<h1>' .vars('new_field'). '</h1>';
        $add_ab->initialize($actionUrl . '?new_field', 'submit');

        $add_ab->add(
            (new FormField('field_name'))
                ->setDefaultValue($fieldData['field_name'])
                ->setValidation($validation)
        );
        $add_ab->add(
            (new FormField('field_name_en'))
                ->setDefaultValue($fieldData['field_name_en'])
                ->setValidation($validation)
        );
        $add_ab->add(
            (new FormField('short'))
                ->setDefaultValue($fieldData['short'])
                ->setValidation($validation)
        );
        $add_ab->transact(vars('submit'), $cancelUrl);

        return $add_ab;
    }

    public function renderEditField(array $field, string $actionUrl, callable $validation): PolyForm
    {
        $edit_conf = new PolyForm();
        echo '<h1>' . vars('field_details') . '</h1>';
        echo '<h2>' . vars('edit') . '</h2>';

        $edit_conf->initialize($actionUrl, 'submit');

        $edit_conf->add(
            (new FormField('field_name'))
                ->setDefaultValue($field['field_name'])
                ->setValidation($validation)
        );
        $edit_conf->add(
            (new FormField('field_name_en'))
                ->setDefaultValue($field['field_name_en'])
                ->setValidation($validation)
        );
        $edit_conf->add(
            (new FormField('short'))
                ->setDefaultValue($field['short'])
                ->setValidation($validation)
        );
        $edit_conf->transact(vars('submit'), 'Field');

        return $edit_conf;
    }


    public function renderDelete(array $field, string $actionUrl, string $baseUrl): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('field_details') . '</h1>';
        echo '<h2>' . vars('delete') . '</h2>';

        $del_conf = new Form();
        $del_conf->initialize($actionUrl, 'submit');
        $del_conf->input_fixed(vars('field_name'), $field['field_name']);
        $del_conf->input_fixed(vars('field_name_en'), $field['field_name_en']);
        $del_conf->input_fixed(vars('short'), $field['short']);
        $del_conf->transact(vars('delete'), $baseUrl);

        require_once($url_ftp . 'templates/bottom.php');

    }

    public function renderFieldOverview(array $fields, string $baseUrl): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp . 'templates/top.php');

        echo '<h1>' . vars('internship_field') . '</h1>';

        echo '<a href="' . $baseUrl . '?new_field" class="btn btn-primary me-2">
        <i class="glyphicon glyphicon-plus" aria-hidden="true"></i>' . vars('new_field') . '</a>';

        echo '<table class="table table-standard">';
        echo '<thead><tr><th>' . vars('field') . '</th><th>' . vars('abbreviation') . '</th><th>' . vars('actions') . '</th></tr></thead>';
        foreach ($fields as $field) {
            echo '<tr>';
            echo '<td>' . $field['field_name'] . ' </td>';
            echo '<td>' . $field['short'] . ' </td>';

            // actions
            echo '<td>';
            echo '<a href="' . $baseUrl . '?edit=' . $field['id'] . '" class="btn btn-primary">
            <i class="glyphicon glyphicon-edit" aria-hidden="true"></i>
            </a> ';
            echo '<a href="' . $baseUrl . '?delete=' . $field['id'] . '" class="btn btn-danger">
            <i class="glyphicon glyphicon-trash" aria-hidden="true"></i></a>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</table>';

        require_once($url_ftp . 'templates/bottom.php');
    }
}
