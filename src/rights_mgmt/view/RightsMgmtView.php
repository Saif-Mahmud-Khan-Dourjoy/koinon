<?php

namespace koinon\rights_mgmt\view;

use FormField;
use koinon\models\common\rights_mgmt\RightsCategory;
use koinon\models\common\rights_mgmt\RightsOverview;
use PolyForm;
use Select;
use TextArea;

class RightsMgmtView
{
    /**
     * Creates and returns delete a confirmation form for rights management
     *
     * @param RightsOverview|RightsCategory|null $right The role/category to be deleted
     * @param string $url_lang Language URL segment
     * @param string $file_url File URL segment
     * @param array<string, mixed> $request Request parameters
     * @param bool $deleteRoleFrom
     * @return PolyForm
     */
    public function createDeleteConfirmationForm(RightsOverview|RightsCategory|null $right, string $url_lang, string $file_url, array $request, bool $deleteRoleFrom = true): PolyForm
    {
        if ($deleteRoleFrom) {
            $title = '<p>'.vars('should_the').' '.vars('right').' <strong>"'.$right->title.'"</strong> '.vars('confirm_delete').'</p>';
            $formAction = $url_lang.$file_url.'?del='.$request['get']['del'];
        } else {
            $title = '<p>'.vars('should_the').' '.vars('category').' <strong>"'.$right->title.'"</strong> '.vars('confirm_delete').'</p>';
            $formAction = $url_lang.$file_url.'?del_cat='.$request['get']['del_cat'];
        }

        $del_lst_form = new PolyForm();
        $del_lst_form->initialize($formAction, 'deleted');
        echo content(117);
        echo '<h2>'.vars('delete').'</h2>';
        echo $title;


        $del_lst_form->transact(vars('delete'), $url_lang.$file_url);

        return $del_lst_form;


    }


    /**
     * Creates and returns an edit form for rights management
     *
     * @param string $url_lang Language URL segment
     * @param string $file_url File URL segment
     * @param array<string, mixed> $request Request parameters
     * @param array<int, string> $categories List of categories
     * @param array<int, string> $yesno Yes/No options
     * @return PolyForm
     */
    public function createEditRoleForm(
        string $url_lang,
        string $file_url,
        array $request,
        array $categories,
        array $yesno
    ): PolyForm {

        $edit_conf = new PolyForm();
        $edit_conf->initialize($url_lang . $file_url . '?edit=' . $request['db']['edit']);
        echo content(117);
        $edit_conf->add(
            (new FormField('title'))
                ->setDefaultValue($request['db']['title'] ?? '')
                ->setRequired()
        );

        $edit_conf->add(
            (new Select('category', $categories))
                ->setDefaultValue($request['db']['category'] ?? '')
                ->setRequired()
        );

        $edit_conf->add(
            (new Select('central_teaching', $yesno))
                ->setDefaultValue($request['db']['central_teaching'] ?? 'Nein')
                ->setRequired()
        );

        $edit_conf->add(
            (new Select('comment_required', $yesno))
                ->setDefaultValue($request['db']['comment_required'] ?? 'Nein')
                ->setRequired()
        );

        $edit_conf->add(
            (new TextArea('description'))
                ->setDefaultValue($request['db']['description'] ?? '')
                ->setRequired()
        );

        $edit_conf->add(
            (new TextArea('internal_note'))
                ->setDefaultValue($request['db']['internal_note'] ?? '')
        );

        $edit_conf->add(
            (new FormField('max_duration'))
                ->setDefaultValue($request['db']['max_duration'] ?? '')
                ->setRequired()
                ->setHelpText(vars('month'))
        );

        // Contact Email Field with Validation
        $validate_mail = function ($data) {
            if (preg_match("/\A\S{1,193}@((\w*\.)?tum\.de|mytum\.de)\Z/", (string)$data)) {
                return 0;
            }
            return vars('error_tum_email_invalid_ansprechpartner');
        };

        $edit_conf->add(
            (new FormField('contact_mail'))
                ->setDefaultValue($request['db']['contact_mail'] ?? '')
                ->setRequired()
                ->setValidation(function ($value) use ($validate_mail) {
                    // First, check the default email validation
                    if (!valid_email($value)) {
                        return 'Please provide a valid email.';
                    }
                    // Then apply the TUM-specific validation
                    return $validate_mail($value);
                })
        );

        $edit_conf->transact(vars('save'), $url_lang . $file_url);

        return $edit_conf;

    }


    /**
     * Creates and returns an edit form for rights management
     *
     * @param string $url_lang Language URL segment
     * @param string $file_url File URL segment
     * @param array<string, mixed> $request Request parameters
     * @return PolyForm
     */
    public function createEditAddFormCategories(string $url_lang, string $file_url, array $request): PolyForm
    {
        $edit_conf = new PolyForm();
        $edit_conf->initialize($url_lang . $file_url . '?edit_cat=' . $request['db']['edit_cat']);
        echo content(117);

        $edit_conf->add(
            (new FormField('title'))
                ->setDefaultValue($request['db']['title'] ?? '')
                ->setRequired()
                ->setValidation(fn ($value) => empty($value) ? 'Please enter a valid title.' : 0)
        );

        $edit_conf->transact(vars('save'), $url_lang . $file_url . '?v=category');
        return $edit_conf;
    }


    /**
     * Displays the overview page with rights and categories
     *
     * @param string $url_ftp Base template path
     * @param string $url_lang Language URL segment
     * @param string $file_url File URL segment
     * @param string $cur_v Current view (rights or category)
     * @param array<int, string> $categories List of categories
     * @param array<int, array<int, array<string, string|int>>> $rights List of rights
     * @return void
     */
    public function displayOverview(
        string $url_ftp,
        string $url_lang,
        string $file_url,
        string $cur_v,
        array $categories,
        array $rights
    ): void {
        require_once($url_ftp . 'templates/top.php');
        echo content(117);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link' . ($cur_v == 'rights' ? ' active' : '') .
            '" href="' . $url_lang . $file_url . '?v=rights">' . vars('rights') . '</a></li>';
        echo '<li class="nav-item"><a class="nav-link' . ($cur_v == 'category' ? ' active' : '') .
            '" href="' . $url_lang . $file_url . '?v=category">' . vars('category') . '</a></li>';
        echo '</ul>';

        echo '<p></p>';

        if ($cur_v == 'rights') {
            $this->displayRightsTab($url_lang, $file_url, $categories, $rights);
        }

        if ($cur_v == 'category') {
            $this->displayCategoryTab($url_lang, $file_url, $categories);
        }

        require_once($url_ftp . 'templates/bottom.php');
    }

    /**
     * Displays the rights tab content
     *
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, string> $categories
     * @param array<int, array<int, array<string, string|int>>> $rights
     * @return void
     */
    private function displayRightsTab(string $url_lang, string $file_url, array $categories, array $rights): void
    {
        echo '<p><a href="' . $url_lang . $file_url . '?edit" class="btn btn-primary" role="button">' .
            '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add') . '</a></p>';

        foreach ($categories as $cid => $category) {
            echo '<h2>' . $category . '</h2>';
            echo '<table class="table table-bordered">';
            echo '<thead><tr><th class="col-sm-5">' . vars('title') . '</th>' .
                '<th>' . vars('max_duration') . '</th><th>' . vars('contact') . '</th>' .
                '<th>' . vars('action') . '</th></tr></thead>';

            if (isset($rights[$cid])) {
                foreach ($rights[$cid] as $rid => $right) {
                    echo '<tr>';
                    echo '<td>' . $right['title'] . '</td>';
                    echo '<td>' . $right['max_duration'] . ' ' . vars('month') . '</td>';
                    echo '<td>' . $right['contact_mail'] . '</td>';
                    echo '<td><a href="' . $url_lang . $file_url . '?edit=' . $rid .
                        '" role="button" class="btn btn-primary">' .
                        '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' .
                        vars('edit') . '</a>';
                    echo ' <a href="' . $url_lang . $file_url . '?del=' . $rid .
                        '" role="button" class="btn btn-danger">' .
                        '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' .
                        vars('delete') . '</a></td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="4">-</td></tr>';
            }
            echo '</table>';
        }
    }

    /**
     * Displays the category tab content
     *
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, string> $categories
     * @return void
     */
    private function displayCategoryTab(string $url_lang, string $file_url, array $categories): void
    {
        echo '<p><a href="' . $url_lang . $file_url . '?edit_cat" class="btn btn-primary" role="button">' .
            '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' .
            vars('add_category') . '</a></p>';
        echo '<table class="table table-bordered">';
        echo '<thead><tr><th>' . vars('title') . '</th><th>' . vars('action') . '</th></tr></thead>';

        foreach ($categories as $cid => $category) {
            echo '<tr>';
            echo '<td>' . $category . '</td>';
            echo '<td><a href="' . $url_lang . $file_url . '?edit_cat=' . $cid .
                '" role="button" class="btn btn-primary">' .
                '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' .
                vars('edit') . '</a>';
            echo ' <a href="' . $url_lang . $file_url . '?del_cat=' . $cid .
                '" role="button" class="btn btn-danger">' .
                '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' .
                vars('delete') . '</a></td>';
            echo '</tr>';
        }
        echo '</table>';
    }

}
