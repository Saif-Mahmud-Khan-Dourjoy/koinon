<?php

namespace koinon\core_infrastructure\views;

use Checkbox;
use FormField;
use InputValidation;
use MultiCheckbox;
use mysqli_result;
use PolyForm;
use Select;
use TextArea;

class LehrstuehleView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public mixed $userdata;
    public int $user_type;


    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata, $user_type;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
        $this->user_type = $user_type;

    }


    /**
     * @param array<int, array<string, string>> $activeLehrstuhlList
     * @param string $pagination
     */
    public function renderLehrstuhlList(array $activeLehrstuhlList, string $pagination): void
    {
        global $url_ftp;
        require_once($url_ftp . 'templates/top.php');

        echo content(24);

        echo '<a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary" role="button">' . vars('back') . '</a>  ';
        echo '<a href="' . $this->url_lang . $this->file_url . 'export/" class="btn btn-primary" role="button">
            <span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars('export') . '</a> ';

        echo '<table class="table table-striped sortableTable">';

        $table_headers = ["text", "text", "text", "text", "text", "text", "text"];
        tableSorter($table_headers);

        echo '<thead>
        <tr>
            <th class="sortable">Name</th>
            <th class="sortable">Department</th>
            <th class="sortable">Label</th>
            <th class="sortable">' . vars('org_num') . '</th>
            <th class="sortable">' . vars('org_id') . '</th>
            <th class="sortable">' . vars('leitung') . '</th>
            <th class="sortable">TUM ID</th>
        </tr>
    </thead>';

        echo '<tbody>';

        // Normalize single-entry input to array of entries
        if (array_keys($activeLehrstuhlList) !== range(0, count($activeLehrstuhlList) - 1)) {
            $activeLehrstuhlList = [$activeLehrstuhlList];
        }

        /** @var array<string, string> $lst */
        foreach ($activeLehrstuhlList as $lst) {
            $name = $lst['name'] ?? '';
            $department = $lst['department'] ?? '';
            $web = $lst['web'] ?? '';
            $tumonline_orgid = $lst['tumonline_orgid'] ?? '';
            $lrz = $lst['lrz'] ?? '';
            $leitung = $lst['leitung'] ?? '';
            $username = $lst['username'] ?? '';

            echo '<tr>';
            echo '<td>' . htmlspecialchars($name) . '</td>';
            echo '<td>' . htmlspecialchars($department) . '</td>';
            echo '<td>' . htmlspecialchars($web) . '</td>';
            echo '<td>' . htmlspecialchars($tumonline_orgid) . '</td>';
            echo '<td>' . htmlspecialchars($lrz) . '</td>';
            echo '<td>' . htmlspecialchars($leitung) . '</td>';
            echo '<td>' . htmlspecialchars($username) . '</td>';
            echo '</tr>';
        }

        echo $pagination;

        echo '</tbody></table>';

        require_once($url_ftp . 'templates/bottom.php');
    }


    /**
     * @param array<string, string> $reqdep
     * @param callable $text_field_validation
     * @param callable $integer_field_validation
     * @param callable $orgIdValidation
     * @param callable $empty_validation
     * @param array<string, mixed> $schools
     * @return PolyForm
     */

    public function renderDepartmentForm(
        array $reqdep,
        callable $text_field_validation,
        callable $integer_field_validation,
        callable $orgIdValidation,
        callable $empty_validation,
        array $schools
    ): PolyForm {
        global $request;
        $edit_lst_form = new PolyForm();

        echo '<div class="mb-4">';
        echo content(24);

        if ($request['db']['edit_dep'] == 0) {
            echo '<h2>' . vars('create_department') . '</h2>';
        } else {
            echo '<h2>' . vars('edit_department') . '</h2>';
        }
        echo '</div>';

        $edit_lst_form->initialize($this->url_lang . $this->file_url . 'department/?edit_dep=' . $request['db']['edit_dep'], 'edited');

        $edit_lst_form->add(
            (new InputValidation('title'))
                ->setValidation($text_field_validation)
                ->setDefaultValue($reqdep['title'])
                ->setRequired()
        );

        $edit_lst_form->add(
            (new InputValidation('title_short'))
                ->setValidation($text_field_validation)
                ->setDefaultValue($reqdep['title_short'])
                ->setRequired()
        );

        $edit_lst_form->add(
            (new InputValidation('tumonline_orgid'))
                ->setValidation($integer_field_validation)
                ->setDefaultValue($reqdep['tumonline'] ?? 0)
                ->setRequired()
        );

        $edit_lst_form->add(
            (new InputValidation('org_id'))
                ->setValidation($orgIdValidation)
                ->setDefaultValue($reqdep['org_id'] ?? '')
                ->setRequired()
        );

        $edit_lst_form->add(
            (new Select('school_id', $schools))
                ->setDefaultValue((!empty($reqdep['school_id']) && isset($schools[$reqdep['school_id']])) ? $reqdep['school_id'] : '')
                ->setValidation($empty_validation)
                ->setSize('col-sm-4')
        );

        $edit_lst_form->add((new Checkbox('internal', [true => vars('yes')]))->setDefaultValue($reqdep['internal'] != null && in_array('1', (array)$reqdep['internal'])));

        $button_text = $request['db']['edit_dep'] > 0 ? vars('edit_department') : vars('add_department');

        $edit_lst_form->transact($button_text, $this->url_lang . $this->file_url . 'department');

        return $edit_lst_form;
    }

    /**
     * @param mysqli_result $dep_req
     * @param array<string, string> $schools
     * @param string $pagination
     */
    public function renderDepartmentList(mysqli_result $dep_req, array $schools, string $pagination): void
    {
        global $url_ftp;

        require_once($url_ftp . 'templates/top.php');
        echo content(24);

        echo '<h2>' . vars('department') . '</h2>';

        echo '<p>
            <a href="' . $this->url_lang . $this->file_url . 'department/?edit_dep=0" class="btn btn-primary" role="button">
                <span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_department') . '
            </a> 
            <a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary" role="button">' . vars('back') . '</a>
          </p>';

        echo '<table class="table table-striped sortableTable">';
        $table_headers = ['text', 'text', 'text', 'text', 'text', 'text'];
        tableSorter($table_headers);

        echo '<thead>
            <tr>
                <th class="sortable">' . vars('name') . '</th>
                <th class="sortable">' . vars('title_short') . '</th>
                <th class="sortable">' . vars('internal') . '</th>
                <th class="sortable">' . vars('org_num') . '</th>
                <th class="sortable">' . vars('org_id') . '</th>
                <th class="sortable">' . vars('school_id') . '</th>
                <th>' . vars('actions') . '</th>
            </tr>
          </thead>';
        echo '<tbody>';


        while ($dep = $dep_req->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars((string) $dep['title']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $dep['title_short']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $dep['internal']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $dep['tumonline']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $dep['org_id']) . '</td>';
            echo '<td>' .
                ($dep['school_id'] != '' && isset($schools[$dep['school_id']]) ? htmlspecialchars($schools[$dep['school_id']]) : vars('school_deleted')) .
                '</td>';
            echo '<td>
                <a href="' . $this->url_lang . $this->file_url . 'department/?edit_dep=' . $dep['id'] . '" class="btn btn-primary" role="button">
                    <span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit_data') . '
                </a> 
                <a href="' . $this->url_lang . $this->file_url . 'department/?del_dep=' . $dep['id'] . '" class="btn btn-danger" role="button">
                    <span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '
                </a>
              </td>';
            echo '</tr>';
        }

        echo $pagination;

        echo '</tbody></table>';

        require_once($url_ftp . 'templates/bottom.php');
    }

    /** @param array{name: string, lrz: string} $lehrstuhl */

    public function renderDeleteLehrstuhlForm(array $lehrstuhl): PolyForm
    {
        global $request;
        $del_lst_form = new PolyForm();

        echo content(24);
        echo '<h2>' . vars('delete_lehrstuhl') . '</h2>';
        echo '<p>' . vars('should_the') . ' ' . vars('chair') . ' <strong>"' . htmlspecialchars((string) $lehrstuhl['name']) . ' (' . htmlspecialchars((string) $lehrstuhl['lrz']) . ')"</strong> ' . vars('confirm_delete') . '</p>';

        $del_lst_form->initialize($this->url_lang . $this->file_url . 'del/' . $request['get']['del'], 'deleted');
        $del_lst_form->transact(vars('delete_lehrstuhl'), $this->url_lang . $this->file_url);

        return $del_lst_form;
    }

    /**
     * @param PolyForm $edit_lst_form
     * @param int $editId
     * @param array<string, string> $reqlst
     * @param callable $departmentValidation
     * @param array<string, string> $departments
     * @param array{lastname: string, firstname: string, username: string} $chair_head
     * @param callable $leitung_new_validation
     * @param array{lastname: string, firstname: string, username: string} $chair_manager
     * @param callable $manager_new_validation
     * @param callable $webValidation
     * @param callable $lrzValidation
     * @param array<string, string> $deputat_options
     * @param array<string, string> $kennzahlen_options
     * @param array<string, string> $ls_kennzahlen
     * @param array<string, string> $rotation_lang
     * @return PolyForm
     */

    public function renderlehrstuehleEdit(
        PolyForm $edit_lst_form,
        int      $editId,
        array    $reqlst,
        callable $departmentValidation,
        array    $departments,
        array    $chair_head,
        callable $leitung_new_validation,
        array    $chair_manager,
        callable $manager_new_validation,
        callable $webValidation,
        callable $lrzValidation,
        array    $deputat_options,
        array    $kennzahlen_options,
        array    $ls_kennzahlen,
        array $rotation_lang
    ): PolyForm {
        global $config, $js_optional_section;
        $edit_lst_form->initialize($this->url_lang . $this->file_url . 'edit/' . $editId, 'edited');

        echo content(24);
        if ($editId == 0) {
            echo '<h2>' . vars('create_lehrstuhl') . '</h2><br>';
        } else {
            echo '<h2>' . vars('edit_lehrstuhl') . '</h2><br>';
        }

        echo '<h4>' . vars('general_data') . '</h4><hr>';
        echo '<p>' . vars('general_data_description') . '</p>';

        $edit_lst_form->add((new FormField('name'))->setMandatory()->setDefaultValue(htmlspecialchars_decode($reqlst['name'])));
        $edit_lst_form->add((new FormField('shortname'))->setMandatory()->setDefaultValue($reqlst['shortname']));
        $edit_lst_form->add((new Select('department', $departments))->setDefaultValue($reqlst['department'])->setValidation($departmentValidation));

        echo '<h4>' . vars('leitung_verwaltung') . '</h4><hr>';
        echo '<p>' . vars('leitung_description') . '</p>';

        if ($editId > 0) {
            $edit_lst_form->input_fixed(vars('leitung'), $chair_head['lastname'] . ', ' . $chair_head['firstname'] . ' (' . $chair_head['username'] . ')');
        }

        $edit_lst_form->add((new FormField('leitung_new'))->setRequired(false)->setInputAddon(vars('email'))->setHelpText(vars('only_on_change'))->setDefaultValue($reqlst['leitung_new'])->setValidation($leitung_new_validation));

        if ($editId > 0) {
            $edit_lst_form->input_fixed(vars('manager'), $chair_manager['lastname'] . ', ' . $chair_manager['firstname'] . ' (' . $chair_manager['username'] . ')');
        }

        $edit_lst_form->add((new FormField('manager_new'))->setRequired(false)->setInputAddon(vars('email'))->setHelpText(vars('only_on_change'))->setDefaultValue($reqlst['manager_new'])->setValidation($manager_new_validation));

        echo '<h4>IT</h4><hr>';
        echo '<p>' . vars('it_description') . '</p>';

        $edit_lst_form->add((new FormField('web'))->setRequired(false)->setDefaultValue($reqlst['web'] ?? '')->setValidation($webValidation));
        $edit_lst_form->add((new FormField('mailpattern'))->setRequired(false)->setHelpText(vars('mailpattern_help'))->setDefaultValue($reqlst['mailpattern'] ?? ''));
        $edit_lst_form->add((new FormField('dns_zone'))->setRequired(false)->setHelpText(vars('dns_zone_help'))->setDefaultValue($reqlst['dns_zone'] ?? ''));
        $edit_lst_form->add((new FormField('lrz'))->setMandatory()->setDefaultValue($reqlst['lrz'] ?? '')->setValidation($lrzValidation));
        $edit_lst_form->add((new FormField('tumonline_orgid'))->setMandatory()->setDefaultValue($reqlst['tumonline_orgid'] ?? ''));

        echo '<h4>' . vars('finance') . '</h4><hr>';
        echo '<p>' . vars('finance_description') . '</p>';

        $edit_lst_form->add((new FormField('kostenstelle'))->setRequired(false)->setDefaultValue($reqlst['kostenstelle'] ?? ''));
        $edit_lst_form->add((new FormField('organisationseinheit'))->setRequired(false)->setDefaultValue($reqlst['organisationseinheit'] ?? ''));
        $edit_lst_form->add((new FormField('orgeinheit_kuerzel'))->setRequired(false)->setDefaultValue($reqlst['orgeinheit_kuerzel'] ?? ''));

        echo '<h4>' . vars('meldungen') . '</h4><hr>';
        echo '<p>' . vars('meldungen_description') . '</p>';

        $config['js'] .= $js_optional_section;

        $edit_lst_form->add((new Select('central_teaching', $deputat_options))->setDefaultValue($reqlst['central_teaching']));
        $edit_lst_form->add((new Select('deputat_req', $deputat_options))->setDefaultValue($reqlst['deputat_req']));
        $edit_lst_form->add((new Select('codeofconduct', $kennzahlen_options))->setDefaultValue($reqlst['codeofconduct']));
        $edit_lst_form->add((new Select('drittmittelantraege_req', $kennzahlen_options))->setDefaultValue($reqlst['drittmittelantraege_req'] ?? 0));
        $edit_lst_form->optional_section('kennzahlen_req', [
            (new Select('kennzahlen_delegate', $ls_kennzahlen))->setDefaultValue($reqlst['kennzahlen_delegate'])->setHelpText(vars('key_no_set') . '.')
        ], $kennzahlen_options, $reqlst['kennzahlen_req'], 0, false);
        $edit_lst_form->add((new Select('praktikum', $kennzahlen_options))->setDefaultValue($reqlst['praktikum']));
        $edit_lst_form->add((new Select('modulemanagement', $kennzahlen_options))->setDefaultValue($reqlst['modulemanagement']));
        $edit_lst_form->add((new Select('masterbi', $kennzahlen_options))->setDefaultValue($reqlst['masterbi']));
        $edit_lst_form->add((new Select('project_studies', $kennzahlen_options))->setDefaultValue($reqlst['project_studies']));
        $edit_lst_form->add((new Select('projectstudiesoffer', $kennzahlen_options))->setDefaultValue($reqlst['projectstudiesoffer']));
        $edit_lst_form->add((new Select('rights', $kennzahlen_options))->setDefaultValue($reqlst['rights']));
        $edit_lst_form->add((new Select('awards', $kennzahlen_options))->setDefaultValue($reqlst['awards']));
        $edit_lst_form->add((new Select('lehrauftraege', $kennzahlen_options))->setDefaultValue($reqlst['lehrauftraege']));
        $edit_lst_form->add((new Select('evaluation', $kennzahlen_options))->setDefaultValue($reqlst['evaluation']));
        $edit_lst_form->add((new Select('thesis', $kennzahlen_options))->setDefaultValue($reqlst['thesis']));
        $edit_lst_form->add((new Select('thesisoffer', $kennzahlen_options))->setDefaultValue($reqlst['thesisoffer']));
        $edit_lst_form->add((new Select('hiwis', $kennzahlen_options))->setDefaultValue($reqlst['hiwis']));

        // Solution 1: Ensure rotation is always an array
        $rotationValue = $reqlst['rotation'] ?? [];
        if (!is_array($rotationValue)) {
            $rotationValue = [$rotationValue]; // Convert string to array
        }

        $edit_lst_form->optional_section('rotationlists', [
            (new MultiCheckbox('rotation', $rotation_lang))->setRequired(false)->setDefaultValue($rotationValue),
            (new FormField('weight_rotation'))->setSize('col-sm-2')->setRequired(false)->setDefaultValue($reqlst['weight_rotation'])
        ], $kennzahlen_options, $reqlst['rotationlists'], required: false);

        echo '<h4>' . vars('comment') . '</h4><hr>';
        echo '<p>' . vars('comment_description') . '</p>';

        $edit_lst_form->add((new TextArea('comment'))->setRequired(false)->setDefaultValue($reqlst['comment'] ?? ''));
        $button_text = $editId > 0 ? vars('edit') : vars('add_lehrstuhl');
        $edit_lst_form->transact($button_text, $this->url_lang . $this->file_url . '/' . $reqlst['department']);

        return $edit_lst_form;
    }

    /**
     * @param array<int|string, array{title_short: float|int|string|null, title: float|int|string|null}> $myDepartment
     * @param int $view
     * @param mysqli_result $lstrequest
     * @param string $pagination
     */

    public function renderLehrstuehlePageOverview(
        array         $myDepartment,
        int           $view,
        mysqli_result $lstrequest,
        string        $pagination
    ): void {
        global $url_ftp;

        require_once($url_ftp . 'templates/top.php');
        echo content(24);
        echo '<p><a href="'.$this->url_lang.$this->file_url.'edit/0" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_lehrstuhl').'</a> ';
        echo '<a href="'.$this->url_lang.$this->file_url.'overview" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-list" aria-hidden="true"></span> '.vars('overview').'</a> ';
        echo '<a href="'.$this->url_lang.$this->file_url.'department" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-tree-conifer" aria-hidden="true"></span> '.vars('department').'</a></p>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        foreach ($myDepartment as $myId => $myfa1) {
            echo '<li class="nav-item"><a class="nav-link';
            if ($view == $myId) {
                echo ' active';
            }
            echo '" href="'.$this->url_lang.$this->file_url.$myId.'">'.$myfa1['title_short'].'</a></li>';
        }
        echo '</ul>';

        echo '<p></p>';


        echo '<p><strong>'.$lstrequest->num_rows.' '.vars('org_in_dept').' '.$myDepartment[$view]['title'].'</strong>';
        echo '</p>';
        echo '<table class="table table-striped sortableTable">';

        $table_headers = ['text', 'text', 'text'];
        tableSorter($table_headers);

        echo '<thead><tr><th style="width:450px;" class="sortable">Name</th><th class="sortable">'.vars('org_id').'</th><th class="sortable">' .vars('leitung').'</th><th style="width:250px;">'.vars('actions').'</th></tr></thead>';
        echo '<tbody>';
        while ($lst	=	$lstrequest->fetch_assoc()) {
            echo '<tr>';
            echo '<td>'.htmlspecialchars_decode((string) $lst['name']).'</td>';
            echo '<td>'.$lst['lrz'].'</td>';
            echo '<td>'.$lst['leitung'].'</td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'edit/'.$lst['id'].'" class="btn mt-1 btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> <a href="'.$this->url_lang.$this->file_url.'del/'.$lst['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
            echo '</tr>';
        }

        echo $pagination;

        echo '</tbody></table>';

        require_once($url_ftp . 'templates/bottom.php');

    }


}
