<?php

namespace App\views\specialization;

use Closure;
use DateTime;
use PolyForm;
use InputValidation;
use DateInput;
use Form;
use Select;
use FormField;

class SpecializationMgmtView
{
    private readonly Closure $text_field_validation;
    private readonly Closure $date_end_validation;

    public function __construct(private $url_lang, private $file_url)
    {
        $this->text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
        $this->date_end_validation = function ($value) {
            global $request;
            $valueDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $value)));
            $startDate = DateTime::createFromFormat('d.m.Y', date('d.m.Y', strtotime((string) $request['post']['date_start_round'])));
            if (!$valueDate || !$startDate) {
                return vars('enter_valid_data'); // Invalid date format
            }
            return ($valueDate < $startDate) ? vars('enter_valid_data') : 0;
        };
    }
    public function render($rounds): void
    {
        global $url_ftp, $userdata; // don't remove userdata, it is used in top.php
        require_once($url_ftp.'templates/top.php');
        echo content(76);
        echo '<p><a href="'.$this->url_lang.$this->file_url.'add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('create_prop_round').'</a>';
        echo ' <a href="'.$this->url_lang.$this->file_url.'config" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-cog" aria-hidden="true"></span> '.vars('config').'</a></p>';
        echo "<h3><?php echo vars('prop_round'); ?></h3>
        <table class='table table-striped'>
            <thead>
            <tr>
                <th>". vars('semester') ."</th>
                <th>". vars('date_start_round')."</th>
                <th>".  vars('prop_limit')."</th>
                <th>". vars('meldungen')."</th>
                <th>".  vars('export')."</th>
                <th>".  vars('actions')."</th>
            </tr>
            </thead>
            <tbody>";
        foreach ($rounds as $round) {
            echo '<tr>';
            echo '<td>'.$round['name'].'</td>';
            if ($round['timestarting'] != '') {
                echo '<td>'.date("d.m.Y", $round['timestarting']).'</td>';
            } else {
                echo '<td>'.'-'.'</td>';
            }
            echo '<td>'.date("d.m.Y", $round['timelimit']).'</td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'Details/'.$round['id'].'" class="btn btn-primary">'.$round['meldungen'].' '.vars('students').'</a></td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'Export/'.$round['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-save-file" aria-hidden="true"></span> '.vars('export').'</a></td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'edit/'.$round['id'].'" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
            echo '<a href="'.$this->url_lang.$this->file_url.'del/'.$round['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></td>';
            echo '</tr>';
        }
        echo "</tbody>
        </table>";
        require_once($url_ftp.'templates/bottom.php');
    }
    public function renderDelRoundForm(): void
    {
        global $request, $url_ftp;
        require_once($url_ftp.'templates/top.php');
        echo content(76);
        echo '<h2>'.vars('delete_prop_round').'</h2>';
        $la_del = new Form();
        $la_del->initialize($this->url_lang.$this->file_url.'del/'.$request['get']['del'], 'deleted');
        $la_del->transact(vars('del_app_round'), $this->url_lang.$this->file_url);
        require_once($url_ftp.'templates/bottom.php');
    }
    public function renderAddRoundForm(): PolyForm
    {
        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;
        $la_add = new PolyForm();
        $la_add->initialize($this->url_lang.$this->file_url.'add', 'added');
        echo content(76);
        echo '<h2>'.vars('create_prop_round').'</h2>';
        $la_add->add((new InputValidation('semester'))->setValidation($this->text_field_validation)->setRequired());
        $la_add->add((new InputValidation('sort_name'))->setValidation($this->text_field_validation)->setRequired());
        $la_add->add((new DateInput('date_start_round'))->setValidation($date_validation)->setHelpText(vars('round_start_text'))->setRequired());
        $la_add->add((new DateInput('date_end_round'))->setValidation($this->date_end_validation)->setHelpText(vars('frist_helptext'))->setRequired());
        $la_add->transact(vars('create_prop_round'), $this->url_lang.$this->file_url);
        return $la_add;
    }
    public function renderDeleteStudentForm($student): void
    {
        global $request, $url_ftp;
        require_once($url_ftp.'templates/top.php');
        echo content(76);
        echo '<p>'.vars('should_the').' '.vars('msg_from').' '.$student['lastname'].', '.$student['firstname'].' '.vars('confirm_delete').'</p>';
        $del_st = new Form();
        $del_st->initialize($this->url_lang.$this->file_url.'Details/'.$request['get']['details'].'/'.$request['get']['student'].'?del_student', 'deleted');
        $del_st->transact(vars('delete'), $this->url_lang.$this->file_url.'Details/'.$request['get']['details']);
        require_once($url_ftp.'templates/bottom.php');
    }
    public function renderAddConfigForm(array $ls, array $specialization): void
    {
        global $url_ftp;
        require_once($url_ftp.'templates/top.php');
        echo '<h1>'.vars('chair').' - '.vars('indents').' - '.vars('alloc2').'</h1>';
        $add_form = new Form();
        $add_form->initialize($this->url_lang.$this->file_url.'config/?conf-add', 'submit');
        $add_form->select_double('chair', 'specialization', $ls, $specialization);
        $add_form->transact(vars('save'), $this->url_lang.$this->file_url.'config');
        require_once($url_ftp.'templates/bottom.php');
    }
    public function renderAddSpecializationForm($is_edit_mode, $specialization_id, $existing_specialization): PolyForm
    {
        $add_form = new PolyForm();
        $add_form->initialize($this->url_lang . $this->file_url . 'config/?' . ($is_edit_mode ? 'vert-edit=' . $specialization_id : 'vert-add'));
        echo '<h1>' . ($is_edit_mode ? vars('edit_spec') : vars('add_spec')) . '</h1>';

        $add_form->add(
            (new FormField('specialization'))
                ->setDefaultValue($request['db']['specialization'] ?? $existing_specialization)
                ->setRequired()
                ->setValidation(fn ($value) => strlen(trim((string)$value)) > 5 ? 0 : vars('enter_valid_data') . ' ' . vars('specialization_length'))
        );
        $add_form->transact(vars($is_edit_mode ? 'update' : 'save'), $this->url_lang . $this->file_url . 'config');
        return $add_form;
    }
    public function renderEditStudentForm($student, $vertiefung): PolyForm
    {
        global $request;
        $email_validation = fn ($value) => (empty($value) or !valid_email($value)) ? vars('enter_valid_data') : 0;
        $bwbnum_validation = fn ($value) => (empty($value) or !preg_match('/^\d-\d{8}$/', (string) $value)) ? vars('enter_valid_data') : 0;
        $vert_validation = function ($value) use ($vertiefung) {
            global $request;
            if ($value == -1 or !isset($vertiefung[$value])) {
                return vars('enter_valid_data');
            }
            if (count(array_count_values([$request['post']['vertiefung_1'], $request['post']['vertiefung_2'], $request['post']['vertiefung_3'], $request['post']['vertiefung_4']])) != 4) {
                return vars('diff_spec');
            }
            return 0;
        };
        $edit_st = new PolyForm();
        echo content(76);
        $edit_st->initialize($this->url_lang.$this->file_url.'Details/'.$request['get']['details'].'/'.$request['get']['student'].'?edit_student', 'edited');
        echo '<h3>'.vars('personal_data').'</h3>';
        $edit_st->add((new InputValidation('bewerbernummer'))->setDefaultValue($student['bewerbernummer'])->setValidation($bwbnum_validation)->setRequired());
        $edit_st->add((new InputValidation('lastname'))->setDefaultValue($student['lastname'])->setValidation($this->text_field_validation)->setRequired());
        $edit_st->add((new InputValidation('firstname'))->setDefaultValue($student['firstname'])->setValidation($this->text_field_validation)->setRequired());
        $edit_st->add((new InputValidation('email'))->setDefaultValue($student['email'])->setValidation($email_validation)->setRequired());
        $edit_st->add((new InputValidation('matrikel'))->setDefaultValue($student['matrikel']));
        echo '<h3>'.vars('spec_choice').'</h3>';
        $edit_st->add((new Select('vertiefung_1', $vertiefung))->setDefaultValue($student['vertiefung_1'])->setValidation($vert_validation)->setRequired());
        $edit_st->add((new Select('vertiefung_2', $vertiefung))->setDefaultValue($student['vertiefung_2'])->setValidation($vert_validation)->setRequired());
        $edit_st->add((new Select('vertiefung_3', $vertiefung))->setDefaultValue($student['vertiefung_3'])->setValidation($vert_validation)->setRequired());
        $edit_st->add((new Select('vertiefung_4', $vertiefung))->setDefaultValue($student['vertiefung_4'])->setValidation($vert_validation)->setRequired());
        $edit_st->transact(vars('edit'), $this->url_lang.$this->file_url.'Details/'.$request['get']['details']);
        return $edit_st;
    }
    public function renderConfigView(array $specializations, array $spec2ls, array $chairs): void
    {
        global $url_ftp, $userdata;
        require_once($url_ftp.'templates/top.php');
        echo content(76);

        echo '<p><a href="'.$this->url_lang.$this->file_url.'config/?vert-add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_vertiefung').'</a></p>';
        echo '<h2>'.vars('indents').'</h2>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>#</th><th>'.vars('indent').'</th><th>'.vars('action').'</th></tr></thead>';
        foreach ($specializations as $id => $vert) {
            echo '<tr>';
            echo '<td>' . $id . '</td>';
            echo '<td>' . $vert . '</td>';
            echo '<td>';
            // Edit button
            echo '<a href="' . $this->url_lang . $this->file_url . 'config/?vert-edit=' . $id . '" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a> ';
            // Delete button
            echo '<a href="' . $this->url_lang . $this->file_url . 'config/?vert-del=' . $id . '" class="btn btn-danger" onclick="return confirm(\'Are you sure you want to delete this specialization?\');"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '<h2>'.vars('spec_to_chair').'</h2>';

        echo '<p><a href="'.$this->url_lang.$this->file_url.'config/?conf-add" class="btn btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_relation').'</a></p>';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>#</th><th>'.vars('indent').'</th><th>'.vars('chair').'</th><th>'.vars('action').'</th></tr></thead>';
        foreach ($spec2ls as $key => $rel) {
            echo '<tr><td>'.$rel['vert'].'</td><td>'.$specializations[$rel['vert']].'</td><td>'.$chairs[$rel['chair']]['shortname'].'</td><td><a href="'.$this->url_lang.$this->file_url.'config/?conf-del='.$key.'" class="btn btn-danger" 
                onclick="return confirm(\'Are you sure you want to delete this allocation? ('.$specializations[$rel['vert']].' - '.$chairs[$rel['chair']]['shortname'].')\')"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a></td></tr>';
        }
        echo '</table>';

        require_once($url_ftp.'templates/bottom.php');
    }
    public function renderEditRoundForm($prop_round): PolyForm
    {
        $date_validation = fn ($value) => (empty($value)) ? vars('enter_valid_data') : 0;
        $prop_limit = date('d.m.Y', $prop_round['timelimit']);
        $prop_starting = date('d.m.Y', $prop_round['timestarting']);

        $ld_edit = new PolyForm();
        $ld_edit->initialize($this->url_lang.$this->file_url.'edit/'.$prop_round['id'], 'edited');
        echo content(76);
        echo '<h2>'.vars('edit_prop_round').'</h2>';
        $ld_edit->add((new InputValidation('semester'))->setValidation($this->text_field_validation)->setDefaultValue($prop_round['name']));
        $ld_edit->add((new InputValidation('sort_name'))->setValidation($this->text_field_validation)->setDefaultValue($prop_round['sorted_name']));
        $ld_edit->add((new DateInput('date_start_round'))->setValidation($date_validation)->setDefaultValue($prop_starting)->setHelpText(vars('round_start_text')));
        $ld_edit->add((new DateInput('date_end_round'))->setValidation($this->date_end_validation)->setDefaultValue($prop_limit)->setHelpText(vars('frist_helptext')));

        $ld_edit->transact(vars('edit_prop_round'), $this->url_lang.$this->file_url);
        return $ld_edit;
    }
    public function renderStudentTable($meldungen, $round, $vertiefung): void
    {
        global $request, $url_ftp;
        require_once($url_ftp.'templates/top.php');
        echo content(76);

        //echo '<h2>'.vars('msg_for').' '.$round['name'].'</h2>';
        echo '<br>';
        echo '<h2>' . vars('msg_for') . ' ' . ($round['name'] ?? ' ') . '</h2>';
        echo '<br>';
        echo '<br>';
        echo '<p><a href="'.$this->url_lang.$this->file_url.'" class="btn btn-secondary">'.vars('back').'</a></p>';

        echo '<table class="table table-striped">';
        echo '<tr>
            <th style="width: 20%;">' . vars('app_number') . '</th>
            <th style="width: 23%;">Student</th>
            <th style="width: 45%;">' . vars('indents') . '</th>
            <th style="width: 12%;">' . vars('actions') . '</th>
        </tr>';
        foreach ($meldungen as $meldung) {
            echo '<tr>';
            echo '<td>'.$meldung['bewerbernummer'].'</td>';
            echo '<td>'.$meldung['lastname'].', '.$meldung['firstname'].'</td>';
            echo '<td>'.$vertiefung[$meldung['vertiefung_1']].', '.$vertiefung[$meldung['vertiefung_2']].', '.$vertiefung[$meldung['vertiefung_3']].', '.$vertiefung[$meldung['vertiefung_4']].'</td>';
            echo '<td><a href="'.$this->url_lang.$this->file_url.'Details/'.$request['get']['details'].'/'.$meldung['id'].'?edit_student" class="btn btn-primary"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a> ';
            echo '<a href="'.$this->url_lang.$this->file_url.'Details/'.$request['get']['details'].'/'.$meldung['id'].'?del_student" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a></td>';
            echo '</tr>';
        }
        echo '</table>';

        require_once($url_ftp.'templates/bottom.php');
    }
}
