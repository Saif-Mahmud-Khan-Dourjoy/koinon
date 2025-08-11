<?php

namespace App\views\specialization;

use Form;
use PolyForm;
use InputValidation;
use Select;

class SpecializationChairView
{
    public function setRounds(array $rounds): void
    {
        $this->rounds = $rounds;
    }

    public function setVertiefung(array $vertiefung): void
    {
        $this->vertiefung = $vertiefung;
    }

    public function setVertiefungQs(array $vertiefung_qs): void
    {
        $this->vertiefung_qs = $vertiefung_qs;
    }

    public function setCurrounds(array $currounds): void
    {
        $this->currounds = $currounds;
    }

    public function setStuds(array $studs): void
    {
        $this->studs = $studs;
    }
    private array $rounds;
    private array $vertiefung;
    private array $vertiefung_qs;
    private array $currounds;
    private array $studs;
    public function __construct(private $url_lang, private $file_url)
    {

    }
    public function renderConfirmMeldung($round)
    {
        global $user_type, $userdata, $request;
        $bimaster = new PolyForm();
        echo content(73);

        echo '<h2>'.vars('spec_notif').' '.$this->currounds[$round]['name'].'</h2>';

        $bimaster->initialize($this->url_lang . $this->file_url . 'Meldung/'. $round, 'checked');
        $bimaster->input_hidden('submitted', $request['post']['submitted']);
        $bimaster->input_hidden('csrf_token_submitted', $request['post']['csrf_token_submitted']);
        echo '<h3>'.vars('personal_data').'</h3>';
        if ($user_type > 0) {
            $bimaster->input_fixed(vars('nachname'), $userdata['lastname']);
            $bimaster->input_fixed(vars('vorname'), $userdata['firstname']);
            $bimaster->input_fixed(vars('email'), $userdata['contact_mail']);
        } else {
            $bimaster->input_fixed(vars('nachname'), $request['post']['nachname']);
            $bimaster->input_fixed(vars('vorname'), $request['post']['vorname']);
            $bimaster->input_fixed(vars('email'), $request['post']['email']);
            $bimaster->input_hidden('nachname', $request['post']['nachname']);
            $bimaster->input_hidden('vorname', $request['post']['vorname']);
            $bimaster->input_hidden('email', $request['post']['email']);
        }
        if ($user_type > 0 and !empty($userdata['matrikel'])) {
            $bimaster->input_fixed(vars('matrikel'), $userdata['matrikel']);
        } else {
            $bimaster->input_fixed(vars('matrikel'), $request['post']['matrikel']);
            $bimaster->input_hidden('matrikel', $request['post']['matrikel']);
        }
        $bimaster->input_fixed(vars('bewerbernummer'), $request['post']['bewerbernummer']);
        $bimaster->input_hidden('bewerbernummer', $request['post']['bewerbernummer']);

        echo '<h3>'.vars('spec_choice').'</h3>';
        $bimaster->input_fixed(vars('vertiefung_1'), $this->vertiefung[$request['post']['vertiefung_1']]);
        $bimaster->input_fixed(vars('vertiefung_2'), $this->vertiefung[$request['post']['vertiefung_2']]);
        $bimaster->input_fixed(vars('vertiefung_3'), $this->vertiefung[$request['post']['vertiefung_3']]);
        // $bimaster->input_fixed(vars('vertiefung_4'), $this->vertiefung_qs[$request['post']['vertiefung_4']]);
        $bimaster->input_fixed(vars('vertiefung_4'), $this->vertiefung[$request['post']['vertiefung_4']]);
        $bimaster->input_hidden('vertiefung_1', $request['post']['vertiefung_1']);
        $bimaster->input_hidden('vertiefung_2', $request['post']['vertiefung_2']);
        $bimaster->input_hidden('vertiefung_3', $request['post']['vertiefung_3']);
        $bimaster->input_hidden('vertiefung_4', $request['post']['vertiefung_4']);

        echo content(75);

        $bimaster->transact('Daten übermitteln', $this->url_lang.$this->file_url);
        return $bimaster;
    }
    public function render($get_round, $get_vert): void
    {
        echo content(73);

        echo '<h2>' . vars('chair') . '-' . vars('overview') . '</h2>';

        /* SWITCH ANTRAGSRUNDE */
        $round_select = new Form();
        $round_select->switch_round($this->rounds, $get_round);
        echo '<div class="row py-4">';
        echo '<form class="row g-3" method="get">';
        echo '<div class="col-md-6">';
        echo '<label for="v" class="form-label" style="margin-left: 10px;">Specialization:</label>';
        echo '<select id="v" name="v" class="form-select" onchange="window.location.href=\'?v=\' + this.options[this.selectedIndex].value">';

        foreach ($this->vertiefung as $key => $vname) {
            echo '<option value="' . $key . '"';
            if ($key == $get_vert) {
                echo ' selected';
            }
            echo '>' . $vname . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</form>';
        echo '</div>';


        echo '<table class="table table-striped">';
        echo '<thead><tr><th>#</th><th>' . vars('nachname') . '</th><th>' . vars('vorname') . '</th><th>Email</th><th>' . vars('major') . '</th></tr></thead>';
        echo '<tbody>';

        $i = 0;
        foreach ($this->studs as $stud) {
            $i++;
            echo '<tr><td>' . $i . '</td><td>' . $stud['lastname'] . '</td><td>' . $stud['firstname'] . '</td><td>' . $stud['email'] . '</td><td>' . $stud['leitfach'] . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    public function renderMeldungShow($meldungdata): void
    {
        global $time;
        echo '<h2>' . vars('spec_notif') . ' ' . $this->currounds[$meldungdata['round_id']]['name'] . '</h2>';
        echo '<h3>' . vars('personal_data') . '</h3>';
        echo '<table class="table table-bordered">';
        if ($meldungdata['timestamp'] > ($time - 60 * 60 * 24)) {
            echo '<tr><td>' . vars('nachname') . '</td><td>' . $meldungdata['lastname'] . '</td></tr>';
            echo '<tr><td>' . vars('vorname') . '</td><td>' . $meldungdata['firstname'] . '</td></tr>';
            echo '<tr><td>' . vars('email') . '</td><td>' . $meldungdata['email'] . '</td></tr>';
        }
        echo '<tr><td>' . vars('matrikel') . '</td><td>' . $meldungdata['matrikel'] . '</td></tr>';
        echo '<tr><td>' . vars('bewerbernummer') . '</td><td>' . $meldungdata['bewerbernummer'] . '</td></tr>';
        echo '</table>';
        echo '<h3>' . vars('spec_choice') . '</h3>';
        echo '<table class="table table-bordered">';
        echo '<tr><td>' . vars('vertiefung_1') . '</td><td>' . $this->vertiefung[$meldungdata['vertiefung_1']] . '</td></tr>';
        echo '<tr><td>' . vars('vertiefung_2') . '</td><td>' . $this->vertiefung[$meldungdata['vertiefung_2']] . '</td></tr>';
        echo '<tr><td>' . vars('vertiefung_3') . '</td><td>' . $this->vertiefung[$meldungdata['vertiefung_3']] . '</td></tr>';
        // echo '<tr><td>' . vars('vertiefung_4') . '</td><td>' . $this->vertiefung_qs[$meldungdata['vertiefung_4']] . '</td></tr>';
        echo '<tr><td>' . vars('vertiefung_4') . '</td><td>' . $this->vertiefung[$meldungdata['vertiefung_4']] . '</td></tr>';
        echo '</table>';

        echo content(75);

        echo '<p>' . vars('submit_on') . ' ' . date('d.m.Y', $meldungdata['timestamp']) . ' ' . vars('verif_code') . ': ' . $meldungdata['submithash'] . '</p>';
        echo '<p><a href="javascript:window.print()" class="btn btn-success hidden-print"><i class="bi bi-printer"></i> ' . vars('print_page') . '</a></p>';
    }
    public function renderMeldungForm($round)
    {
        global $user_type, $userdata, $url_ftp;
        $bimaster = new PolyForm();
        echo content(73);

        echo '<h2>'.vars('spec_notif').' '.$this->currounds[$round]['name'].'</h2>';
        $text_field_validation = fn ($value) => (empty($value) || strlen((string)$value) > 255) ? vars('enter_valid_data') : 0;
        $email_validation = fn ($value) => (empty($value) or !valid_email($value)) ? vars('enter_valid_data') : 0;
        $bwbnum_validation = fn ($value) => (empty($value) or !preg_match('/^\d-\d{8}$/', (string) $value)) ? vars('enter_valid_data') : 0;
        $vert_validation = function ($value) {
            global $request;
            if ($value == -1 or !isset($this->vertiefung[$value])) {
                return vars('enter_valid_data');
            }
            if (count(array_count_values([$request['post']['vertiefung_1'], $request['post']['vertiefung_2'], $request['post']['vertiefung_3'], $request['post']['vertiefung_4']])) != 4) {
                return vars('diff_spec');
            }
            return 0;
        };
        $vertqs_validation = function ($value) {
            global $request;
            //  if ($value == -1 or !isset($this->vertiefung_qs[$value])) {
            if ($value == -1 or !isset($this->vertiefung[$value])) {
                return vars('enter_valid_data');
            }
            if (count(array_count_values([$request['post']['vertiefung_1'], $request['post']['vertiefung_2'], $request['post']['vertiefung_3'], $request['post']['vertiefung_4']])) != 4) {
                return vars('enter_valid_data');
            }
            return 0;
        };
        $bimaster->initialize($this->url_lang . $this->file_url . 'Meldung/'. $round, 'submitted');
        echo '<h3>'.vars('personal_data').'</h3>';
        if ($user_type > 0) {
            $bimaster->input_fixed(vars('nachname'), $userdata['lastname']);
            $bimaster->input_fixed(vars('vorname'), $userdata['firstname']);
            $bimaster->input_fixed(vars('email'), $userdata['contact_mail']);
        } else {
            $bimaster->add((new InputValidation('nachname'))->setValidation($text_field_validation)->setRequired(true));
            $bimaster->add((new InputValidation('vorname'))->setValidation($text_field_validation)->setRequired());
            $bimaster->add((new InputValidation('email'))->setValidation($email_validation)->setRequired());
        }
        if ($user_type > 0 and !empty($userdata['matrikel'])) {
            $bimaster->input_fixed(vars('matrikel'), $userdata['matrikel']);
        } else {
            $bimaster->add((new InputValidation('matrikel'))->setHelpText(vars('(falls vorhanden)'))->setSize('col-3')->setRequired());
        }
        $bimaster->add((new InputValidation('bewerbernummer'))->setValidation($bwbnum_validation)->setRequired()->setHelpText('(Format: 2-00123456) Sie finden diese in TUMonline unter "Bewerbungen"')->setSize('col-sm-3'));
        echo '<h3>'.vars('spec_choice').'</h3>';
        $bimaster->add((new Select('vertiefung_1', $this->vertiefung))->setValidation($vert_validation)->setRequired());
        $bimaster->add((new Select('vertiefung_2', $this->vertiefung))->setValidation($vert_validation)->setRequired());
        $bimaster->add((new Select('vertiefung_3', $this->vertiefung))->setValidation($vert_validation)->setRequired());
        //$bimaster->add((new Select('vertiefung_4', $this->vertiefung_qs))->setValidation($vertqs_validation)->setRequired());
        $bimaster->add((new Select('vertiefung_4', $this->vertiefung))->setValidation($vertqs_validation)->setRequired());
        //                        if($user_type==0) {
        //                            echo '<div class="g-recaptcha" data-sitekey="'.$config['captcha_sitekey'].'"></div>';
        //                            echo '<p></p>';
        //                        }
        $bimaster->transact(vars('check_data'), $this->url_lang.$this->file_url);
        return $bimaster;
    }
    public function renderCurrentRounds(): void
    {
        echo content(73);
        echo '<h2>' . vars('report_spec') . '</h2>';

        echo '<hr>';
        echo '<p>' . vars('select_vertiefung_semester') . '</p>';
        echo '<div class="list-group">';
        foreach ($this->currounds as $prop) {
            echo '<a class="list-group-item list-group-item-action" href="' . $this->url_lang . $this->file_url . 'Meldung/' . $prop['id'] . '">';
            echo '<h4 class="mb-1">' . $prop['name'] . '</h4>';
            echo '<p class="mb-1">' . vars('frist') . ': ' . date('d.m.Y H:i', $prop['timelimit']) . ' ' . vars('time') . '</p>';
            echo '</a>';
        }
        echo '</div>';
    }
}
