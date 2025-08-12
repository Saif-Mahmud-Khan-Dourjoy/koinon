<?php

namespace koinon\core_infrastructure\views;

use Closure;
use InputValidation;
use koinon\models\common\study_program\Studiengang;
use koinon\models\common\study_program\StudiengangBuendel;
use PolyForm;
use Select;

class StudyprogramsView
{
    public string $url_lang;
    public string $url_ftp;
    public string $file_url;

    public function __construct()
    {
        global $url_lang, $url_ftp, $file_url;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
    }

    /**
     * Render the delete confirmation page for a study program bundle.
     * @param array<string, array<string,string|int|null>> $request
     * @param array<int|string, int|string|null> $schools The list of schools.
     * @param StudiengangBuendel $buendel The details of the bundle to be deleted.
     */
    public function renderDeleteConfirmation(array $request, StudiengangBuendel $buendel, array $schools): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('studiengang_settings') . '</h1>';

        echo '<h2>' . vars('delete') . '</h2>';
        $del_std = new PolyForm();
        $del_std->initialize($this->url_lang . $this->file_url . '?del_buendel=' . $request['db']['del_buendel'], 'submit');
        $del_std->input_fixed(vars('name'), $buendel->title);
        $del_std->input_fixed(vars('org_num'), $buendel->tumonline_id);
        $del_std->input_fixed(vars('org_id'), $buendel->org_id);
        $del_std->input_fixed(vars('school_id'), ($buendel->school_id !== null && isset($schools[$buendel->school_id]) ? $schools[$buendel->school_id] : vars('school_deleted_plaintext')));
        $del_std->transact(vars('confirm'), $this->url_lang . $this->file_url . '?v=buendel', button_class_transact_custom: 'btn-danger mb-1');

        require_once($this->url_ftp . 'templates/bottom.php');
    }

    /**
     * Render the edit and add a page for a study program bundle.
     * @param array<string, array<string,int|string|null>> $request
     * @param Closure(mixed): (int|string) $title_validation
     * @param Closure(mixed): (int|string) $org_id_validation
     * @param Closure(mixed): (int|string) $org_num_kennzahl_validation
     * @param array<int|string, int|string|null> $schools
     * @return PolyForm
     */

    public function renderEditBuendel(array $request, Closure $title_validation, Closure $org_id_validation, Closure $org_num_kennzahl_validation, array $schools): PolyForm
    {
        $edit_std = new PolyForm();
        echo '<h1>' . vars('studiengang_settings') . '</h1>';
        echo '<h2>' . vars('create_edit_bundle') . '</h2>';
        echo '<br>';
        $edit_std->initialize($this->url_lang . $this->file_url . '?edit_buendel=' . $request['db']['edit_buendel']);
        $edit_std->add((new InputValidation('title'))->setDefaultValue($request['db']['title'])->setRequired()->setValidation($title_validation));
        $edit_std->add((new InputValidation('org_num'))->setDefaultValue($request['db']['org_num'])->setRequired()->setValidation($org_num_kennzahl_validation));
        $edit_std->add((new InputValidation('org_id'))->setDefaultValue($request['db']['org_id'])->setRequired()->setValidation($org_id_validation));
        $edit_std->add((new Select('school_id', $schools, true))->setDefaultValue((!empty($request['db']['school_id']) && isset($schools[$request['db']['school_id']])) ? $request['db']['school_id'] : '')->setRequired()->setSize('col-sm-4'));
        $edit_std->transact(vars('save'), $this->url_lang . $this->file_url . '?v=buendel');
        return $edit_std;
    }

    /**
     * @param int $program_id
     * @param Studiengang $studiengang
     * @return PolyForm
     */
    public function renderDeleteConfirmationProgram(int $program_id, Studiengang $studiengang): PolyForm
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('studiengang_settings') . '</h1>';

        echo '<h2>' . vars('delete') . '</h2>';

        $del_std = new PolyForm();
        $del_std->initialize($this->url_lang . $this->file_url . '?del_program=' . $program_id);
        $del_std->input_fixed(vars('name'), $studiengang->name);
        $del_std->input_fixed(vars('shortname'), $studiengang->short);
        $del_std->input_fixed(vars('kennzahl_tumonline'), $studiengang->kennzahl);
        $del_std->transact(vars('delete'), $this->url_lang . $this->file_url, button_class_transact_custom: 'btn-danger mb-1');


        return $del_std;
    }

    /**
     * Render the edit and add a page for a study program bundle.
     * @param array<string, array<string,int|string|null>> $request
     * @param Closure(mixed): (int|string) $name_validation
     * @param Closure(mixed): (int|string) $short_validation
     * @param Closure(mixed): (int|string) $org_id_validation
     * @param Closure(mixed): (int|string) $org_num_kennzahl_validation
     * @param array<int,string> $buendel
     * @param array<int,string> $degrees
     * @return PolyForm
     */
    public function renderEditProgram(array $request, Closure $name_validation, Closure $short_validation, Closure $org_id_validation, Closure $org_num_kennzahl_validation, array $buendel, array $degrees): PolyForm
    {
        $edit_std = new PolyForm();
        echo '<h1>' . vars('studiengang_settings') . '</h1>';
        echo '<h2>' . vars('ce_study_program') . '</h2>';
        echo '<br>';

        $edit_std->initialize($this->url_lang . $this->file_url . '?edit_program=' . $request['db']['edit_program'], 'submit');
        $edit_std->add((new InputValidation('name'))->setDefaultValue(($request['db']['name']) ?? '')->setRequired()->setValidation($name_validation));
        $edit_std->add((new InputValidation('short'))->setDefaultValue($request['db']['short'] ?? '')->setRequired()->setValidation($short_validation));
        $edit_std->add((new Select('bsc_msc', $degrees, true))->setDefaultValue((isset($request['db']['degree']) && $request['db']['degree'] != 0) ? $request['db']['degree'] : '')->setRequired()->setSize('col-sm-4'));
        $edit_std->add((new InputValidation('pruefberechtigte'))->setDefaultValue($request['db']['pruefberechtigte'] ?? '')->setRequired()->setTitle(vars('pruefberechtigte_hint')));
        $edit_std->add((new InputValidation('kennzahl'))->setDefaultValue($request['db']['kennzahl'] ?? '')->setRequired()->setValidation($org_num_kennzahl_validation));
        $edit_std->add((new Select('buendel', $buendel, true))->setDefaultValue((isset($request['db']['buendel']) && $request['db']['buendel'] != 0) ? $request['db']['buendel'] : '')->setRequired()->setSize('col-sm-4'));
        $edit_std->add((new InputValidation('org_id'))->setDefaultValue($request['db']['org_id'] ?? '')->setRequired()->setValidation($org_id_validation));
        $edit_std->add((new InputValidation('org_num'))->setDefaultValue($request['db']['org_num'] ?? '')->setRequired()->setValidation($org_num_kennzahl_validation));
        $edit_std->transact(vars('save'), $this->url_lang . $this->file_url);
        return $edit_std;
    }

    /**
     * @param string $cur_v
     * @param array<int, array<string, mixed>> $studiengangs
     * @param array<int, StudiengangBuendel> $studiengang_buendels
     * @param array<int|string, int|string|null> $schools
     * @param array<int|string, int|string|null> $degrees
     * @param string $pagination_p
     * @param string $pagination_b
     * @return void
     */
    public function renderOverview(string $cur_v, array $studiengangs, array $studiengang_buendels, array $schools, $degrees, $pagination_p, $pagination_b): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<h1>' . vars('studiengang_settings') . '</h1>';

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link';
        if ($cur_v == 'program') {
            echo ' active';
        }
        echo '" href="'.$this->url_lang.$this->file_url.'?v=program">'.vars('program').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link';
        if ($cur_v == 'buendel') {
            echo ' active';
        }
        echo '" href="'.$this->url_lang.$this->file_url.'?v=buendel">'.vars('studiengangsbuendel').'</a></li>';
        echo '</ul>';

        echo '<p></p>';

        if ($cur_v == 'program') {
            echo '<div class="col-md-6">';
            echo '<a href="' . $this->url_lang . $this->file_url . '?edit_program" class="btn btn-primary me-2"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_new') . '</a>';
            echo '<a href="' . $this->url_lang . $this->file_url . '?export=1" class="btn btn-primary"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> ' . vars("export") . '</a>';
            echo '</div>';

            echo '<table class="table table-standard sortableTable">';
            $table_headers = ['text', 'text', 'text', 'text',  'text', 'text', 'text'];
            tableSorter($table_headers);

            echo '<thead><tr><th class="sortable">' . vars('kennzahl_tumonline') . '</th><th class="sortable">' . vars('name') . '</th><th class="sortable">' . vars('shortname') . '</th><th class="sortable">' . vars('bsc_msc') . '</th><th class="sortable">' . vars('org_id') . '</th><th class="sortable">' . vars('org_num') . '</th><th class="sortable">' . vars('pruefberechtigte') . '</th><th></th></tr></thead>';

            foreach ($studiengangs as $studiengang) {
                echo '<tr>';
                echo '<td>' . $studiengang['kennzahl'] . ' </td>';
                echo '<td>' . $studiengang['name'] . '</td>';
                echo '<td>' . $studiengang['short'] . '</td>';
                if (isset($degrees[$studiengang['degree']])) {
                    echo '<td>' . $degrees[$studiengang['degree']] . '</td>';
                } else {
                    echo '<td><span class="text-danger">' . vars('miss_degree_warning') .'</span></td>';
                }
                echo '<td>' . $studiengang['org_id'] . '</td>';
                echo '<td>' . $studiengang['tumonline_id'] . '</td>';
                echo '<td><a href="' . $this->url_lang . 'Administration/Examiners?studyprogram=' . $studiengang['id'] . '">' . $studiengang['pruefberechtigte_count'] . '</a></td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . '?edit_program=' . $studiengang['id'] . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> <a href="' . $this->url_lang . $this->file_url . '?del_program=' . $studiengang['id'] . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
                echo '</tr>';
            }
            echo $pagination_p;
            echo '</table>';
        }
        if ($cur_v == 'buendel') {
            echo '<p><a href="' . $this->url_lang . $this->file_url . '?edit_buendel" class="btn btn-primary"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('create_new') . '</a></p>';

            echo '<table class="table table-standard sortableTable">';
            $table_headers = ['text', 'text', 'text', 'text'];
            tableSorter($table_headers);

            echo '<thead><tr><th class="sortable">' . vars('name') . '</th><th class="sortable">' . vars('org_id') . '</th><th class="sortable">' . vars('org_num') . '</th><th class="sortable">' . vars('school_id') . '</th><th></th></tr></thead>';
            foreach ($studiengang_buendels as $key => $buendel) {
                $school_text = ($buendel->school_id != '' && isset($schools[$buendel->school_id]) ? $schools[$buendel->school_id] : vars('school_deleted'));
                echo '<tr>';
                echo '<td>' . $buendel->title . ' </td>';
                echo '<td>' . $buendel->org_id . '</td>';
                echo '<td>' . $buendel->tumonline_id . '</td>';
                echo '<td>' . $school_text . '</td>';
                echo '<td><a href="' . $this->url_lang . $this->file_url . '?edit_buendel=' . $buendel->id . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> ' . vars('edit') . '</a> <a href="' . $this->url_lang . $this->file_url . '?del_buendel=' . $buendel->id . '" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> ' . vars('delete') . '</a></td>';
                echo '</tr>';
            }
            echo $pagination_b;
            echo '</table>';
        }
        require_once($this->url_ftp . 'templates/bottom.php');
    }
}
