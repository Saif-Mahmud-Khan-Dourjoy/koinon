<?php

namespace koinon\lehrdeputat\view;

use FormField;
use MultiCheckbox;
use mysqli_result;
use PolyForm;
use Select;
use TextArea;

class LehrdeputatVeranstaltungenView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /** @var array<string, mixed> */
    public array $userdata;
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
     * Renders a confirmation form for deleting a Lehrveranstaltung (event).
     *
     * @param mysqli_result $deputat_va_req Result set containing the event to be deleted.
     * @return PolyForm Form object for confirming the deletion.
     */
    public function renderDeleteEventConfirmation(mysqli_result $deputat_va_req): PolyForm
    {
        global $request;

        $del_lv = new PolyForm();
        $deputat_va = $deputat_va_req->fetch_assoc();

        echo content(202);
        echo '<h2>' . vars('del_event') . '</h2>';

        if (is_array($deputat_va)) {
            echo '<p>' . vars('should_event') . ' <strong>"' . $deputat_va['title'] . ' (' . $deputat_va['sws'] . ' SWS)"</strong> ' . vars('confirm_delete') . '</p>';
        }
        $del_lv->initialize($this->url_lang . $this->file_url . 'LV_loeschen/' . $request['db']['del'], 'deleted');
        $del_lv->transact(vars('delete'), $this->url_lang . $this->file_url);

        return $del_lv;
    }


    /**
     *
     *  Renders the form for creating a new Lehrveranstaltung (teaching event).
     * @param int $round
     * @param array<string, array<string, mixed>> $request
     * @param callable $empty_validation
     * @param callable $lv_number_validation
     * @param callable $boolean_validation
     * @param array<int, string> $lv_cat_plain
     * @param array<int, string> $yesno
     * @param array<int, float> $select_block_duration
     * @param callable $lv_dauer_validation
     * @param callable $sws_validation
     * @param callable $participant_validation
     *
     * @return PolyForm The form object to be rendered in the UI.
     */
    public function renderLehrveranstaltungForm(
        int $round,
        array $request,
        callable $empty_validation,
        callable $lv_number_validation,
        callable $boolean_validation,
        array $lv_cat_plain,
        array $yesno,
        array $select_block_duration,
        callable $lv_dauer_validation,
        callable $sws_validation,
        callable $participant_validation
    ): PolyForm {
        $add_lv = new PolyForm();
        echo content(202);
        echo '<h2>' . vars('reg_event') . '</h2>';


        echo '<div style="margin-top: 20px;"></div>';

        $add_lv->initialize($this->url_lang . $this->file_url . 'neue_LV/' . $round);
        $add_lv->add((new FormField('lehrveranstaltung'))->setDefaultValue($request['post']['lehrveranstaltung'])->setValidation($empty_validation));
        $add_lv->add((new FormField('lv_number'))->setDefaultValue($request['post']['lv_number'])->setValidation($lv_number_validation));
        $add_lv->add((new Select('lv_category', $lv_cat_plain, false, false, 'selectcategory(this.value)'))->setDefaultValue($request['post']['lv_category'])->setValidation($boolean_validation));

        echo '<div id="lv_dauer_type">';
        echo '<div class="row">';

        // Handle blockveranstaltung-specific logic
        if ($request['post']['blockveranstaltung'] == 1) {
            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($request['post']['blockveranstaltung'])->setValidation($boolean_validation)->setSize('col-md-6')->setHelpText(vars('is_block_event')));
            echo '</div>';
            $add_lv->input_hidden('lv_dauer_type', 2);
            echo '<div class="row">';
            $add_lv->add((new Select('lv_dauer', $select_block_duration))->setDefaultValue($request['post']['lv_dauer'])->setValidation($lv_dauer_validation)->setSize('col-md-6')->setHelpText(vars('days')));
        } else {
            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($request['post']['blockveranstaltung'])->setValidation($boolean_validation)->setSize('col-md-6')->setHelpText(vars('is_block_event')));
            echo '</div>';
            $add_lv->input_hidden('lv_dauer_type', 1);
            echo '<div class="row">';
            $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($request['post']['lv_dauer'])->setValidation($sws_validation)->setSize('col-md-6')->setInputAddon('SWS'));
        }

        echo '</div>';
        echo '<div class="col-md-2">';
        echo '</div>';
        echo '</div>';

        // Add other form fields
        $add_lv->add((new Select('interdisziplinaer', $yesno))->setDefaultValue($request['post']['interdisziplinaer'])->setValidation($boolean_validation));
        $add_lv->add((new Select('sto_vorgesehen', $yesno))->setDefaultValue($request['post']['sto_vorgesehen'])->setValidation($boolean_validation));
        $add_lv->add((new FormField('lehrveranstaltung_teilnehmer'))->setDefaultValue($request['post']['lehrveranstaltung_teilnehmer'])->setValidation($participant_validation));
        $add_lv->add((new TextArea('comments'))->setDefaultValue($request['post']['comments'])->setHelpText('(optional)')->setRequired(false));

        // Add submit button
        $add_lv->transact(vars('submit'), $this->url_lang . $this->file_url . '?r=' . $round);

        return $add_lv;
    }

    /**
     * Renders the form for editing an existing Lehrveranstaltung (teaching event).
     *
     * @param array{db: array{edit: int|string}, post: array<string, mixed>} $request
     * @param array<int, string> $lv_cat_plain
     * @param callable $empty_validation
     * @param array<string, mixed> $deputat_va
     * @param callable $lv_number_validation
     * @param callable $boolean_validation
     * @param array<int, string> $yesno
     * @param array<int, float> $select_block_duration
     * @param int|string|null $closest_key
     * @param callable $lv_dauer_validation
     * @param callable $sws_validation
     * @param callable $participant_validation
     *
     * @return PolyForm The form object for rendering.
     */
    public function renderEditForm(
        array      $request,
        array      $lv_cat_plain,
        callable   $empty_validation,
        array      $deputat_va,
        callable   $lv_number_validation,
        callable   $boolean_validation,
        array      $yesno,
        array      $select_block_duration,
        int|string|null $closest_key,
        callable   $lv_dauer_validation,
        callable   $sws_validation,
        callable   $participant_validation
    ): PolyForm {
        $add_lv = new PolyForm();
        echo content(202);
        echo '<h2 class="mb-4">' . vars('edit_event') . '</h2>';
        $add_lv->initialize($this->url_lang . $this->file_url . 'LV_bearbeiten/' . $request['db']['edit'], 'edited');
        $add_lv->add((new FormField('lehrveranstaltung'))->setDefaultValue($deputat_va['title'])->setValidation($empty_validation));
        $add_lv->add((new FormField('lv_number'))->setDefaultValue($deputat_va['lvnr'] ?? '')->setValidation($lv_number_validation));
        $add_lv->add((new Select('lv_category', $lv_cat_plain, false, false, 'selectcategory(this.value)'))->setDefaultValue($deputat_va['type'])->setValidation($boolean_validation));


        echo '<div id="lv_dauer_type">';
        if ($request['post']['blockveranstaltung'] == 1) {
            echo '<div class="row">';
            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setValidation($boolean_validation)->setHelpText(vars('is_block_event')));
            echo '</div>';
            echo '<div class="row">';
            $add_lv->input_hidden('lv_dauer_type', 2);
            echo '</div>';
            echo '<div class="row">';
            $add_lv->add((new Select('lv_dauer', $select_block_duration))->setDefaultValue($closest_key)->setValidation($lv_dauer_validation)->setHelpText('Tage'));
            echo '</div>';
            echo '<div class="col-md-2">';
            echo '</div>';
        } elseif ($request['post']['blockveranstaltung'] == 2) {
            echo '<div class="row">';
            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setValidation($boolean_validation)->setHelpText(vars('is_block_event')));
            echo '</div>';
            echo '<div class="row">';
            $add_lv->input_hidden('lv_dauer_type', 1);
            echo '</div>';
            echo '<div class="row">';
            $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($deputat_va['sws'])->setSize('col-md-6')->setInputAddon('SWS')->setValidation($sws_validation));
            echo '</div>';
        } elseif ($request['post']['blockveranstaltung'] == -1) {
            echo '<div class="row">';
            $add_lv->add((new Select('blockveranstaltung', $yesno, false, false, 'blockcheck(this.value)'))->setDefaultValue($deputat_va['block'])->setSize('col-sm-3')->setValidation($boolean_validation)->setHelpText('<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' . '  ' . vars('is_block_event')));
            echo '</div>';
            echo '<div class="row">';
            $add_lv->input_hidden('lv_dauer_type', -1);
            echo '</div>';
            echo '<div class="row">';
            $add_lv->add((new FormField('lv_dauer'))->setDefaultValue($deputat_va['sws'])->setSize('col-md-6')->setInputAddon('SWS')->setValidation($sws_validation));
            echo '</div>';
        }
        echo '<div class="col-md-2">';
        echo '</div>';
        echo '</div>';


        $add_lv->add((new Select('interdisziplinaer', $yesno, false, false, 'triangle_mark(\'interdisziplinaer\'+this.value)'))->setDefaultValue($deputat_va['interdisciplinary'])->setValidation($boolean_validation)->setHelpText($deputat_va['interdisciplinary'] == -1 ? '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' : ''));
        $add_lv->add((new Select('sto_vorgesehen', $yesno, false, false, 'triangle_mark(\'sto_vorgesehen\'+this.value)'))->setDefaultValue($deputat_va['sto_vorgesehen'])->setValidation($boolean_validation)->setHelpText($deputat_va['sto_vorgesehen'] == -1 ? '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' : ''));
        $add_lv->add((new FormField('lehrveranstaltung_teilnehmer'))->setDefaultValue($deputat_va['teilnehmer'])->setValidation($participant_validation)->setHelpText($deputat_va['teilnehmer'] == '' ? '<span id="helpBlock" class="form-text text-muted">' . '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' . '</span>' : ''));
        $add_lv->add((new TextArea('comments'))->setDefaultValue($deputat_va['comments'] ?? '')->setHelpText('(optional)')->setRequired(false));
        $add_lv->transact(vars('edit'), $this->url_lang . $this->file_url);

        return $add_lv;
    }

    /**
     * Renders the form for copying courses between teaching rounds.
     *
     * @param array<int, string> $all_rounds
     * @param array<int, string> $rounds_not_submitted
     * @param callable $copy_from_validation
     *
     * @return PolyForm The form object to be rendered.
     */
    public function renderCopyCoursesForm(
        array $all_rounds,
        array $rounds_not_submitted,
        callable $copy_from_validation
    ): PolyForm {

        $verpfl_copy = new PolyForm();
        echo content(202);
        echo '<h2>' . vars('copy_courses_TL') . '</h2>';
        echo '<p>' . vars('sel_copy_sem') . ':</p>';

        $verpfl_copy->initialize($this->url_lang . $this->file_url . 'kopieren', 'sent');
        $verpfl_copy->add((new Select('copy_from', $all_rounds))->setValidation($copy_from_validation));
        $verpfl_copy->add((new Select('copy_to', $rounds_not_submitted)));
        $verpfl_copy->transact(vars('continue'), $this->url_lang . $this->file_url);

        return $verpfl_copy;

    }

    /**
     * Renders the second step of the form for copying teaching obligations (Verpflichtungen).
     *
     * @param array<int, string> $all_rounds
     * @param array<string, array<string, mixed>> $request
     * @param array<int, string> $copy_verpflichtete
     * @param callable $empty_validation
     *
     * @return PolyForm The form object to be rendered.
     */
    public function renderCopyCoursesStepTwoForm(
        array $all_rounds,
        array $request,
        array $copy_verpflichtete,
        callable $empty_validation
    ): PolyForm {

        $verpfl_copy2 = new PolyForm();
        echo content(202);
        echo '<h2>' . vars('copy_courses_TL') . '</h2>';
        echo '<p><strong>' . vars('sel_copy_sem') . ':</strong></p>';
        echo '<p>' . $all_rounds[$request['post']['copy_from']] . ' -> ' . $all_rounds[$request['post']['copy_to']] . '</p>';

        $verpfl_copy2->initialize($this->url_lang . $this->file_url . 'kopieren', 'sent_2');
        $verpfl_copy2->input_hidden('csrf_token_sent', $request['db']['csrf_token_sent']);
        $verpfl_copy2->input_hidden('sent', true);
        $verpfl_copy2->input_hidden('copy_approval', 'true');
        $verpfl_copy2->input_hidden('copy_from', $request['db']['copy_from']);
        $verpfl_copy2->input_hidden('copy_to', $request['db']['copy_to']);
        $verpfl_copy2->add((new MultiCheckbox('copy_id', $copy_verpflichtete))->setValidation($empty_validation));
        $verpfl_copy2->transact(vars('lehrdeputat_copy_obligor'), $this->url_lang . $this->file_url);

        return $verpfl_copy2;

    }

    /**
     * Renders a dynamic form section for changing mark status.
     *
     * @param array<int, string> $yesno
     * @return void
     */
    public function renderChangeMarkStatusForm(array $yesno): void
    {
        global $request;
        echo '<div class="row mb-2">';
        if (str_contains((string)$request['get']['change_mark_status'], 'interdisziplinaer')) {
            $status_sel_interdisziplinaer = str_contains((string)$request['get']['change_mark_status'], '1') ? 1 : 2;
            echo '<div class="row mb-2"><label for="interdisziplinaer" class="col-md-3 col-form-label text-end">' . vars('interdisziplinaer') . '</label>';
            echo '<div class="col-sm-2"><select name="interdisziplinaer" id="interdisziplinaer" class="form-control form-select" onchange="triangle_mark(\'interdisziplinaer\+this.value)">';
            foreach ($yesno as $key => $value) {
                echo '<option value="' . $key . '"';
                if ($key == $status_sel_interdisziplinaer) {
                    echo ' selected';
                }
                echo '>' . $value . '</option>';
            }
        } // 2. sto_vorgesehen (=According to FPSO)
        elseif (str_contains((string)$request['get']['change_mark_status'], 'sto_vorgesehen')) {
            $status_sel_sto_vorgesehen = str_contains((string)$request['get']['change_mark_status'], '1') ? 1 : 2;
            echo '<div class="row mb-2"><label for="sto_vorgesehen" class="col-md-3 col-form-label text-end">' . vars('sto_vorgesehen') . '</label>';
            echo '<div class="col-sm-2"><select name="sto_vorgesehen" id="sto_vorgesehen" class="form-select" onchange="triangle_mark(\'sto_vorgesehen\'+this.value)">';
            foreach ($yesno as $key => $value) {
                echo '<option value="' . $key . '"';
                if ($key == $status_sel_sto_vorgesehen) {
                    echo ' selected';
                }
                echo '>' . $value . '</option>';
            }
        } // 3. lehrveranstaltung_teilnehmer (=number of participants)
        elseif (str_contains((string)$request['get']['change_mark_status'], 'lehrveranstaltung_teilnehmer')) {
            $teilnehmer_user_input = str_replace("lehrveranstaltung_teilnehmer", "", $request['get']['change_mark_status']);
            echo '<div class="row mb-2">';
            echo '<label for="lehrveranstaltung_teilnehmer" class="col-md-3 col-form-label text-end">' . vars('lehrveranstaltung_teilnehmer') . '</label>';
            echo '<div class="col-sm-2"><div class="input-group">';
            echo '<input type="text" class="form-control" id="lehrveranstaltung_teilnehmer" name="lehrveranstaltung_teilnehmer" value="' . $teilnehmer_user_input . '" onchange="triangle_mark(\'lehrveranstaltung_teilnehmer\'+this.value)" placeholder="' . vars('lehrveranstaltung_teilnehmer') . '" />';
            echo '</div>';
        }
        echo '</div></div></div>';
    }


    /**
     * Renders form fields for block events including conditional duration inputs.
     *
     * @param array<int, string> $yesno
     * @param array<int, float> $select_block_duration
     * @param int                  $block_sel
     * @param array<string, array<string, mixed>> $request
     *
     * @return void
     */
    public function renderBlockveranstaltungFields(
        array $yesno,
        array $select_block_duration,
        int $block_sel,
        array $request
    ): void {
        echo '<div class="row mb-2">';
        echo '<div class="row mb-2">';
        echo '<label for="blockveranstaltung" class="col-md-3 col-form-label text-end">' . vars('block_event') . '</label>';
        echo '<div class="col-md-6">';
        echo '<select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';

        foreach ($yesno as $key => $value) {
            echo '<option value="' . $key . '"';
            if ($key == $block_sel) {
                echo ' selected';
            }
            echo '>' . $value . '</option>';
        }

        echo '</select>';
        echo '</div>';
        echo '<div class="col-md-3">';
        echo '<div class="form-text">' . vars('is_block_event') . '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        if (isset($request['get']['add_deputatlv_block']) && $request['get']['add_deputatlv_block'] == 1) {
            echo '<input name="lv_dauer_type" value="2" type="hidden">';
            echo '<div class="row mb-2">';
            echo '<div class="row mb-2">';
            echo '<label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
            echo '<div class="col-md-6">';
            echo '<select name="lv_dauer" id="lv_dauer" class="form-select">';
            foreach ($select_block_duration as $key => $val) {
                echo '<option value="' . $key . '">' . $val . '</option>';
            }
            echo '</select>';
            echo '</div>';
            echo '<div class="col-md-3">';
            echo '<div class="form-text">' . vars('days') . '</div>';
        } else {
            echo '<input type="hidden" name="lv_dauer_type" value="1">';
            echo '<div class="row mb-2">';
            echo '<div class="row mb-2">';
            echo '<label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
            echo '<div class="col-md-6">';
            echo '<div class="input-group">';
            echo '<input class="form-control" id="lv_dauer" name="lv_dauer" value="" placeholder="Veranstaltungsdauer" type="text">';
            echo '<div class="input-group-text">SWS</div>';
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }


    /**
     * Renders the form for specifying duration of a course (SWS or block days),
     * depending on whether the course is a block event or not.
     *
     * @param array<string, mixed> $res
     * @param array<int, string> $yesno
     * @param array<int, float> $select_block_duration
     *
     * @return void
     */
    public function renderDauerForm(
        array $res,
        array $yesno,
        array $select_block_duration
    ): void {

        if ($res) {
            if ($res['dauer_type'] == 1) {
                echo '<div class="row mb-2">';
                echo '<div class="row mb-2">';
                echo '<label for="blockveranstaltung" class="col-md-3 col-form-label text-end">' . vars('block_event') . '</label>';
                echo '<div class="col-md-6"><select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';
                foreach ($yesno as $key => $value) {
                    echo '<option value="' . $key . '"';
                    if ($key == 2) {
                        echo ' selected';
                    }
                    echo '>' . $value . '</option>';
                }
                echo '<select name="blockveranstaltung" id="blockveranstaltung" class="form-select" onchange="blockcheck(this.value)">';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                echo '<input type="hidden" name="lv_dauer_type" value="1">';
                echo '<div class="row"><div class="row mb-3"><label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
                echo '<div class="col-md-6"><div class="input-group"><input class="form-control" id="lv_dauer" name="lv_dauer" value="" placeholder="Veranstaltungsdauer" type="text">';
                echo '<div class="input-group-text">SWS</div></div></div></div>';

            } elseif ($res['dauer_type'] == 2) {
                echo '<div class="row mb-3 align-items-center"><div class="row mb-2"><label for="blockveranstaltung" class="col-md-3 control-label text-end">' . vars('block_event') . '</label>';
                echo '<div class="col-sm-2"><p class="form-control-static" style="margin-bottom: 0; font-size: 1rem;">Ja</p></div>';
                echo '<div class="col-md-6">';
                echo '<div class="form-text">' . vars('is_block_event') . '</div>';
                echo '</div></div></div>';
                echo '<script>const sel = document.getElementById(\'blockveranstaltung\'); sel.selectedIndex=1;</script>';
                echo '<input name="blockveranstaltung" value="1" type="hidden">';

                echo '<input name="lv_dauer_type" value="2" type="hidden">';
                echo '<div class="row mb-2"><div class="row mb-2"><label for="lv_dauer" class="col-md-3 col-form-label text-end">' . vars('lv_dauer') . '</label>';
                echo '<div class="col-md-6"><select name="lv_dauer" id="lv_dauer" class="form-select">';
                foreach ($select_block_duration as $key => $val) {
                    echo '<option value="' . $key . '">' . $val . '</option>';
                }
                echo '</select></div>';
                echo '<div class="col-md-3">';
                echo '<div class="form-text">' . vars('days') . '</div>';
                echo '</div>';
            }
        }

        echo '</table>';

    }

    /**
     * Renders the form for editing a Lehrdeputat entry.
     *
     * @param array<string, mixed> $request
     * @param array<string, string> $lv_user
     * @param float $max_perc
     *
     * @return void
     */
    public function renderEditDeputatForm(
        array $request,
        array $lv_user,
        float $max_perc
    ): void {

        echo '<div class="form-inline" >';
        echo '<div class="form-group"><input type="hidden" name="lvid" value="' . $request['db']['lvid'] . '" /></div>';
        echo '<div class="form-group"><input type="hidden" name="ldid" value="' . $request['db']['ldid'] . '" /></div>';
        echo '<div class="form-group">' . $lv_user['lastname'] . ', ' . $lv_user['firstname'] . '</div>';
        echo '<div class="form-group"><div class="input-group" style="width:150px;">';
        echo '<input id = "'.$request['db']['lvid'] .'_' . $request['db']['ldid'] . '_number" type="number" name="percentage" placeholder="Anteil" value="' . $request['db']['current'] . '" class="form-control" style="width:60px;" min="1" max="' . $max_perc . '">';
        echo '<div class="input-group-addon">%</div>';
        echo '</div></div>';
        echo '</div><br></div>';
        echo '<span><a onclick="editdeputatsubmitform(' . $request['db']['lvid'] . ', ' . $request['db']['ldid'] . ')" class="btn btn-primary" role="button">' . vars('submit') . '</a></span>';
        echo '</div>';

    }

    /**
     * Renders the header section of the Lehrdeputat page including round switch, navigation tabs,
     * action buttons, checkbox filter, and category filter select box.
     *
     * @param array<int, string> $round
     * @param int $get_round
     * @param int $check_submit
     * @param bool $display_missing_info
     * @param array<string, mixed> $request
     * @param array<int|string, array<string, mixed>> $lv_category
     *
     * @return void
     */
    public function renderLehrdeputatHeaderSection(
        array $round,
        int $get_round,
        int $check_submit,
        bool $display_missing_info,
        array $request,
        array $lv_category
    ): void {

        echo content(202);

        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link amenu" href="'.$this->url_lang.'Lehrdeputate/Erfassung/Verpflichtete?r='.$get_round.'">'.vars('lehrverpflichteter').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu active" href="'.$this->url_lang.$this->file_url.'?r='.$get_round.'">'.vars('events').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="'.$this->url_lang.'Lehrdeputate/Erfassung/Arbeiten?r='.$get_round.'">'.vars('sup_work').'</a></li>';
        echo '</ul>';

        echo '<p></p>';

        if ($check_submit == 0) {
            echo '<p><a href="'.$this->url_lang.$this->file_url.'neue_LV/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_course').'</a>';
            echo ' <a href="'.$this->url_lang.$this->file_url.'kopieren/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-duplicate" aria-hidden="true"></span> '.vars('copy_courses').'</a>';
        }

        if ($check_submit != 0) {
            echo '<div class="alert alert-success" role="alert">'.vars('dep_submitted').'</div>';
        }


        echo '<div class="row justify-content-center">';
        echo '<div class="form-check ms-3">';
        echo '<input class="form-check-input" type="checkbox" id="missingInfo" name="display_missing_info" value="true" onchange="window.location.href=\'?display_missing_info=\' + this.checked"';
        if ($display_missing_info) {
            echo ' checked';
        }
        echo '>';
        echo '<label class="form-check-label" for="missingInfo">'.vars('courses_with_missing_info').'</label>';
        echo '</div>';

        echo '<form class="d-flex align-items-center mb-3 col-auto" method="get">';
        echo '<div class="d-flex align-items-center">';
        echo '<label for="filter" class="form-label me-2 col-3">'.vars('filter_view').':</label>';
        $request['get']['filter'] ??= 0;
        echo '<select id="filter" name="filter" class="form-select col-4" onchange="window.location.href=\'?filter=\' + this.options[this.selectedIndex].value">';
        echo '<option value="0">'.vars('show_all').'</option>';
        foreach ($lv_category as $key => $lvcatfilt) {
            echo '<option value="'.$key.'"';
            if ($key == $request['get']['filter']) {
                echo ' selected';
            }
            echo '>'.$lvcatfilt['art'].'</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</form>';
        echo '</div>';

    }

    /**
     * Renders a Lehrveranstaltung (course) card with details, deputat users, and action buttons.
     *
     * @param array<string, mixed> $deputat_va
     * @param array<int, array<string, mixed>> $lv_category
     * @param int $check_submit
     * @param mysqli_result $lv_usr_req
     *
     * @return void
     */
    public function renderLehrveranstaltungCard(
        array $deputat_va,
        array $lv_category,
        int $check_submit,
        mysqli_result $lv_usr_req
    ): void {

        echo '<div class="card mb-3">';
        if (is_null($deputat_va['interdisciplinary']) or is_null($deputat_va['sto_vorgesehen']) or is_null($deputat_va['block']) or is_null($deputat_va['teilnehmer'])) {
            echo '<div class="card-header"><h3 class="card-title">' . $deputat_va['title'] . ' ' . '<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="'.vars('fill_fields').'"></span></h3></div>';
        } else {
            echo '<div class="card-header"><h3 class="card-title">' . $deputat_va['title'] . '</h3></div>';
        }
        echo '<div class="card-body">';
        echo '<p><span>'.vars('art').': '.$lv_category[$deputat_va['type']]['art'].'</span>';
        echo '<span> | '.$deputat_va['sws'].' SWS</span>';
        $lufv_sws = $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
        echo '<span> | LUFV: <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($lufv_sws, 2).' SWS</span></span>';
        if ($check_submit == 0) {
            echo '<span class="float-end" style="margin-left: 15px;">';
            echo '<a href="'.$this->url_lang.$this->file_url.'LV_bearbeiten/'.$deputat_va['id'].'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit_data').'</a> ';
            echo '<a href="'.$this->url_lang.$this->file_url.'LV_loeschen/'.$deputat_va['id'].'" class="btn btn-danger"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a>';
            echo '</span>';
        }
        echo '</p>';

        echo '<div id="deputat_users_'.$deputat_va['id'].'">';
        $sum_percentage = 0;
        while ($lv_usr = $lv_usr_req->fetch_assoc()) {
            $percentage = (float) $lv_usr['percentage'] * 100;
            $sum_percentage += $lv_usr['percentage'];
            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];
            echo '<p>'.$percentage.' %: '.$lv_usr['lastname'] . ', ' . $lv_usr['firstname'].': <span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$lv_category[$deputat_va['type']]['faktor'].'">'.round($calc_sws, 1).' SWS</span>';
            if ($check_submit == 0) {
                echo '<a onclick="editdeputat('.$deputat_va['id'].', '.$lv_usr['id'].', '.((float) $lv_usr['percentage'] * 100).')" class="btn btn-primary" style="margin-left: 5px;"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';
                echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 15px;"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            }
            echo '</p>';
        }
        if ($check_submit == 0 and $sum_percentage < 1) {
            echo '<div id="add_deputat_'.$deputat_va['id'].'"></div>';
            echo '<p><a onclick="adddeputat('.$deputat_va['id'].')" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }


    /**
     * Render an error alert indicating value must not exceed 100.
     *
     * @return void
     */
    public function renderExceedLimitAlert(): void
    {
        echo '<div class="alert alert-danger" role="alert">' . vars('not_exceed_100') . '</div>';
    }


    /**
     * Render the form to add a Lehrverpflichteter (teaching staff) to a course.
     *
     * @param string $url
     * @return void
     */
    public function renderAddDeputatForm(string $url): void
    {
        global $request;
        echo '<form class="form-inline" method="post" name="adddeputatform" action="' . $url . 'src/lehrdeputat/lehrdeputat_veranstaltungen.php?adddeputat_post" onsubmit="return false;">';
        echo '<div class="form-group"><input type="hidden" name="lvid" value="' . $request['db']['lvid'] . '" /></div>';
        echo '<div class="form-group"><select name="lehrverpflichteter" class="form-select" id="lehrverpflichteter_' . $request['db']['lvid'] . '">';
    }


    /**
     * Render a single option element for a Lehrverpflichteter user.
     *
     * @param array<string, mixed> $lv_user Associative array with 'id', 'lastname', and 'firstname'.
     * @return void
     */
    public function renderLehrverpflichteterOption(array $lv_user): void
    {
        echo '<option value="' . $lv_user['id'] . '">' . $lv_user['lastname'] . ', ' . $lv_user['firstname'] . '</option>';
    }


    /**
     * Render the remaining portion of the add deputat form including select close, percentage input, and submit button.
     *
     * @param float $rem_perc The remaining percentage value to pre-fill in the input.
     * @return void
     */
    public function renderAddDeputatFormEnd(float $rem_perc): void
    {
        global $request;
        echo '</select></div>';
        echo '<div class="form-group"><div class="input-group" style="width:150px;"><input type="text" name="percentage" placeholder="Anteil" value="' . $rem_perc . '" class="form-control" style="width:50px;"><div class="input-group-addon">%</div></div></div>';
        echo '<span><a onclick="adddeputatsubmitform(' . $request['db']['lvid'] . ', adddeputatform.lehrverpflichteter.value, adddeputatform.percentage.value)" class="btn btn-primary" role="button">' . vars('submit') . '</a></span>';
        echo '</form>';
    }


    /**
     * Outputs an alert message that the value must not exceed 100.
     *
     * @return void
     */
    public function renderNotExceed100Alert(): void
    {
        echo '<div class="alert alert-danger" role="alert">' . vars('not_exceed_100') . '</div>';
    }


    /**
     * Outputs an alert message to fill the form correctly.
     *
     * @return void
     */
    public function renderFillCorrectlyAlert(): void
    {
        echo '<div class="alert alert-danger" role="alert">' . vars('fill_correctly') . '</div>';
    }


    /**
     * Render deputat user percentage line with edit/delete buttons and add deputat button if allowed.
     *array<array{id: int, firstname: string, lastname: string, percentage: float|int}>|null
     * @param array<array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
     * @param int   $check_submit Submission check flag (0 = not submitted)
     * @param int   $lvid         Lehrverpflichteter ID for add deputat container and button
     * @param array<string, mixed> $deputat_va
     * @param array<int, array<string, mixed>> $lv_category
     * @return void
     */
    public function renderLehrverpflichteterLine(
        array $lv_usrs,
        array $deputat_va,
        int $check_submit,
        int $lvid,
        array $lv_category
    ): void {
        $total_percentage = 0;
        foreach ($lv_usrs as $lv_usr) {
            $percentage = $lv_usr['percentage'] * 100;
            $total_percentage += $percentage;
            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $lv_category[$deputat_va['type']]['faktor'];

            echo '<p>' . $percentage . ' %: ' . $lv_usr['lastname'] . ', ' . $lv_usr['firstname'] . ': <span style="font-style:italic; color: #006400;" title="'
                . $deputat_va['sws'] . ' SWS * ' . $percentage . ' % * Faktor ' . $lv_category[$deputat_va['type']]['faktor'] . '">'
                . round($calc_sws, 1) . ' SWS</span>';

            if ($check_submit === 0) {
                echo '<a onclick="editdeputat(' . $deputat_va['id'] . ', ' . $lv_usr['id'] . ', ' . $percentage . ')" class="btn btn-primary" style="margin-left: 5px;">'
                    . '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';
                echo '<a onclick="deldeputat(' . $deputat_va['id'] . ', ' . $lv_usr['id'] . ')" class="btn btn-danger" style="margin-left: 15px;">'
                    . '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            }

            echo '</p>';
        }
        if ($check_submit === 0 && $total_percentage < 100) {
            echo '<div id="add_deputat_' . $lvid . '"></div>';
            echo '<p><a onclick="adddeputat(' . $lvid . ')" class="btn btn-primary" role="button">'
                . '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_obligors') . '</a></p>';
        }

        ob_end_flush();
        exit();

    }


    /**
     * Render a paragraph message indicating a department comment was deleted.
     *
     * @return void
     */
    public function renderDepCommDelMessage(): void
    {
        echo '<p><strong>' . vars('dep_comm_del') . '</strong></p>';
    }


    /**
     * Render deputat user list with calculated SWS and edit/delete/add buttons.
     *
     * @param array<int, array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
     *        List of users assigned to the course.
     * @param array{id: int, title: string, type: string, sws: float} $deputat_va
     *        Deputat-related values including type and sws.
     * @param int $check_submit Status flag to determine if editing is allowed (0 = editable).
     * @param array{db: array{lvid: int}} $request Request array containing DB parameters including course ID.
     * @param array<int, array<string, mixed>> $lv_category Category data array indexed by type.
     *
     * @return void
     */
    public function renderDeputatUserList(array $lv_usrs, array $deputat_va, int $check_submit, array $request, array $lv_category): void
    {
        foreach ($lv_usrs as $lv_usr) {
            $percentage = $lv_usr['percentage'] * 100;
            $faktor = $lv_category[$deputat_va['type']]['faktor'];
            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $faktor;

            echo '<p>' . $percentage . ' %: ' . $lv_usr['lastname'] . ', ' . $lv_usr['firstname'] . ': ';
            echo '<span style="font-style:italic; color: #006400;" title="' . $deputat_va['sws'] . ' SWS * ' . $percentage . ' % * Faktor ' . $faktor . '">';
            echo round($calc_sws, 1) . ' SWS</span>';

            if ($check_submit === 0) {
                echo '<a onclick="editdeputat(' . $deputat_va['id'] . ', ' . $lv_usr['id'] . ', ' . $percentage . ')" class="btn btn-primary" style="margin-left: 5px;">';
                echo '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';

                echo '<a onclick="deldeputat(' . $deputat_va['id'] . ', ' . $lv_usr['id'] . ')" class="btn btn-danger" style="margin-left: 15px;">';
                echo '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            }

            echo '</p>';
        }

        if ($check_submit === 0) {
            echo '<div id="add_deputat_' . $request['db']['lvid'] . '"></div>';
            echo '<p><a onclick="adddeputat(' . $request['db']['lvid'] . ')" class="btn btn-primary" role="button">';
            echo '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> ' . vars('add_obligors') . '</a></p>';
        }
    }


    /**
     * Renders deputat info for each user.
     *
     * @param array<int, array{id: int, firstname: string, lastname: string, percentage: float}> $lv_usrs
     *         List of users assigned to the course.
     * @param array{id: int, title: string, type: string, sws: float} $deputat_va
     *        Deputat-related values including type and sws.
     * @param array<int, array<string, mixed>> $lv_category Category data array indexed by type.
     * @param int $check_submit Flag to control whether edit/delete buttons should be shown.
     */
    public function renderDeputatUserInfo(array $lv_usrs, array $deputat_va, array $lv_category, int $check_submit): void
    {
        foreach ($lv_usrs as $lv_usr) {
            $percentage = $lv_usr['percentage'] * 100;
            $faktor = $lv_category[$deputat_va['type']]['faktor'];
            $calc_sws = $lv_usr['percentage'] * $deputat_va['sws'] * $faktor;

            echo '<p>'.$percentage.' %: '.$lv_usr['lastname'].', '.$lv_usr['firstname'].': ';
            echo '<span style="font-style:italic; color: #006400;" title="'.$deputat_va['sws'].' SWS * '.$percentage.' % * Faktor '.$faktor.'">';
            echo round($calc_sws, 1).' SWS</span>';

            if ($check_submit == 0) {
                echo '<a onclick="editdeputat('.$deputat_va['id'].', '.$lv_usr['id'].', '.$percentage.')" class="btn btn-primary" style="margin-left: 5px;">';
                echo '<span class="glyphicon glyphicon-edit" aria-hidden="true"></span></a>';

                echo '<a onclick="deldeputat('.$deputat_va['id'].', '.$lv_usr['id'].')" class="btn btn-danger" style="margin-left: 15px;">';
                echo '<span class="glyphicon glyphicon-trash" aria-hidden="true"></span></a>';
            }

            echo '</p>';
        }
    }


    /**
     * Renders the add deputat button and container div.
     *
     * @param int $lvid Lehrveranstaltung ID used for DOM element ID and JS function.
     */
    public function renderAddDeputatButton(int $lvid): void
    {
        echo '<div id="add_deputat_'.$lvid.'"></div>';
        echo '<p><a onclick="adddeputat('.$lvid.')" class="btn btn-primary" role="button">';
        echo '<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('add_obligors').'</a></p>';
    }


    /**
     * Renders the top section of the deputat view with heading and layout start.
     */
    public function renderDeputatTop(): void
    {
        require_once($this->url_ftp.'templates/top.php');
        echo content(202);
        echo '<h2>'.vars('reg_event').'</h2>';
        echo '<hr>';
        echo '<div class="list-group">';
    }


    /**
     * Renders a list-group item for an unsubmitted deputat round.
     *
     * @param array<string, mixed> $prop
     * @param int $check_submit Flag indicating whether submission is allowed (0 = not submitted).
     * @param bool &$all_submitted Reference to flag that controls whether the heading is shown.
     */
    public function renderUnsubmittedDeputatRound(int $check_submit, bool &$all_submitted, array $prop): void
    {
        if ($check_submit == 0) {

            // Found at least one unsubmitted round
            if ($all_submitted) {
                // Show heading only once before the first unsubmitted item
                echo '<strong>' . vars('select_deputat_arbeit_round') . '</strong>';
                $all_submitted = false;
            }

            echo '<a class="list-group-item" href="'.$this->url_lang.$this->file_url.'neue_LV/'.$prop['id'].'">';
            echo '<h4 class="list-group-item-heading">'.$prop['name'].'</h4>';
            echo '<p class="list-group-item-text">'.vars('datepicker').': '.date('d.m.Y H:i', $prop['timelimit']).' Uhr</p>';
            echo '</a>';
        }
    }


    /**
     * Renders the closing section of the deputat view including
     * the "no active semester" message (if applicable), closing tags, and bottom template.
     *
     * @param bool $all_submitted Indicates if all rounds have been submitted.
     */
    public function renderDeputatFooter(bool $all_submitted): void
    {
        if ($all_submitted) {
            echo '<strong>' . vars('no_sem_active') . '</strong>';
        }

        echo '</div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }


    public function renderNoAplicationRound(): void
    {
        require_once($this->url_ftp.'templates/top.php');
        echo vars('no_deputat_round');
        require_once($this->url_ftp.'templates/bottom.php');
    }

}
