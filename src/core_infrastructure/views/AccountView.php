<?php

namespace koinon\core_infrastructure\views;

use Form;
use PolyForm;
use FormField;

readonly class AccountView
{
    public function __construct(private string $url_ftp)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @param callable $leitung_new_validation
     * @param callable $web_validation
     * @param array<string, mixed> $userdata
     */
    public function renderAccountPage(array $data, $leitung_new_validation, $web_validation, $userdata): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        $this->renderUserDataSection($data);

        $this->renderOrganizationsSection($data);

        if ($userdata['user_type'] >= 2) {
            $this->renderOrganizationEditForm($data['url_lang'], $data['chair_data'], $leitung_new_validation, $web_validation);

        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderUserDataSection(array $data): void
    {
        echo vars('my_account_own_data');

        // Start the form properly
        echo '<form method="post" action="' . $data['url_lang'] . 'Mein-Account/edit">';
        echo '<input type="hidden" name="edited" value="true">';

        $acc_form = new PolyForm();
        $acc_form->input_fixed(vars('username'), $data['userData']['username']);
        $acc_form->input_fixed(vars('name'), $data['userData']['contact_name']);
        $acc_form->input_fixed(vars('email'), $data['userData']['contact_mail']);
        $acc_form->radio('instant_email', $data['yesno_options'], $data['emailPreference'], null, null, vars('email_preference'));

        echo '<div class="row mb-3"><div class="' . Form::$default_offset_size_label . ' ' . Form::$default_size_input . '">';
        echo '<button type="submit" class="btn btn-primary mb-1">' . vars('edit_data') . '</button>';
        echo '</div></div>';
        echo '</form>';
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderOrganizationsSection(array $data): void
    {
        echo vars('my_account_org');

        $organizations = $data['organizations'];

        if ($organizations['count'] < 2) {
            $firstSchool = reset($organizations['bySchool']);
            $firstOrg = reset($firstSchool);
            echo htmlspecialchars_decode((string)$firstOrg['name']);
            return;
        }

        $this->renderOrganizationSelectionForm($organizations, $data['url_lang']);
    }

    /**
     * @param array<string, mixed> $organizations
     * @param string $url_lang
     */
    private function renderOrganizationSelectionForm(array $organizations, string $url_lang): void
    {

        echo '<form method="post" action="' . $url_lang . 'Mein-Account/">';
        echo '<input type="hidden" name="new_org" value="true">';

        echo '<div class="row mb-3">';
        echo '<label for="org" class="col-md-3 col-form-label text-end">' . vars('chair') . '</label>';
        echo '<div class="col-md-6">';

        foreach ($organizations['bySchool'] as $school_name => $orgs) {
            echo '<strong>' . htmlspecialchars((string)$school_name) . '</strong><br>';

            foreach ($orgs as $org) {
                $checked = ($org['id'] == $organizations['lastUsedId']) ? 'checked' : '';
                echo '<div class="form-check">';
                echo '<input class="form-check-input" name="org" type="radio" value="' . $org['id'] . '" id="org_' . $org['id'] . '" ' . $checked . '>';
                echo '<label class="form-check-label" for="org_' . $org['id'] . '">' . htmlspecialchars_decode((string)$org['name']) . '</label>';
                echo '</div>';
            }
            echo '<br>';
        }

        echo '</div>';
        echo '</div>';

        echo '<div class="row mb-3"><div class="' . Form::$default_offset_size_label . ' ' . Form::$default_size_input . '">';
        echo '<button type="submit" class="btn btn-primary mb-1">' . vars('change') . '</button>';
        echo '</div></div>';
        echo '</form>';
    }

    /**
     * @param string $url_lang
     * @param array<string, mixed> $data
     * @param array{lastname: string, firstname: string, username: string} $chair_head
     * @param callable $leitung_new_validation
     * @param callable $web_validation
     */
    private function renderOrganizationEditForm(string $url_lang, array $chair_data, $leitung_new_validation, $web_validation): void
    {

        global $reqlst, $request;

        $defaultWeb = $request['post']['web'] ?? $chair_data['web'];
        $defaultKostenstelle = $request['post']['kostenstelle'] ?? $chair_data['kostenstelle'];

        echo "<h3>" . vars('edit') . " " . vars('chair') . " " . vars('data') . "</h3>";

        // echo '<form method="post" action="' . $url_lang . 'Mein-Account/edit">';
        // echo '<input type="hidden" name="chair_edited" value="true">';

        $edit_lst_form = new PolyForm();
        $edit_lst_form->initialize($url_lang . 'Mein-Account/edit', 'chair_edited');
        $edit_lst_form->input_hidden('chair_id', $chair_data['chair_id']);
        $edit_lst_form->input_fixed(vars('leitung'), $chair_data['lastname'] . ', ' . $chair_data['firstname'] . ' (' . $chair_data['username'] . ')');
        $edit_lst_form->add((new FormField('leitung_new'))->setRequired(false)->setInputAddon(vars('email'))->setHelpText(vars('only_on_change'))->setDefaultValue($reqlst['leitung_new'])->setValidation($leitung_new_validation));
        $edit_lst_form->add((new FormField('web'))->setRequired(false)->setDefaultValue($defaultWeb)->setValidation($web_validation));
        $edit_lst_form->add((new FormField(name: 'kostenstelle'))->setRequired(false)->setDefaultValue($defaultKostenstelle));

        echo '<div class="row mb-3"><div class="' . Form::$default_offset_size_label . ' ' . Form::$default_size_input . '">';
        echo '<button type="submit" class="btn btn-primary mb-1">' . vars(var: 'edit_data') . '</button>';
        echo '</div></div>';
        echo '</form>';
    }
}
