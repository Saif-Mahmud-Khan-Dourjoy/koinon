<?php

namespace koinon\lehrdeputat\view;

use Closure;
use FormField;
use MultiCheckbox;
use mysqli_result;
use PolyForm;
use Select;
use TextArea;

class LehrdeputatPersonenView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    /** @var array<string, mixed> */
    public array $userdata = [];
    public int $user_type;
    /** @var array<string, mixed> */
    private array $config;

    public function __construct()
    {
        global $url_lang, $file_url, $url_ftp, $userdata, $user_type, $config;
        $this->url_ftp = $url_ftp;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->userdata = $userdata;
        $this->user_type = $user_type;
        $this->config = $config;
    }


    /**
     * @param array<string, mixed> $lv
     * @param array<string, mixed> $request
     */
    public function renderDeleteConfirmation(array $lv, array $request): PolyForm
    {
        $ld_del = new PolyForm();
        echo content(53);
        echo '<h2>'.vars('del_teaching_oblig').'</h2>';
        echo '<p>'.vars('should_TA').' <strong>"'.$lv['firstname'].' '.$lv['lastname'].' ('.$lv['bezeichnung'].')"</strong> '.vars('confirm_delete').'</p>';
        $ld_del->initialize($this->url_lang.$this->file_url.'loeschen/'.$request['db']['del'], 'deleted');
        $ld_del->transact(vars('delete'), $this->url_lang.$this->file_url.'?r='.$lv['round_id']);

        return $ld_del;
    }


    /**
     *  Renders the edit form for Lehrdeputat Personen.
     *
     * @param array<string, mixed> $edit_ld_user
     * @param array<string, mixed> $request
     * @param string|int $get_round
     * @param Closure(string): (string|int) $field_validation Function to validate field value, returns error string or 0
     * @param Closure(string): (string|int) $sws_validation Function to validate SWS value, returns error string or 0
     * @param array<int, string> $amtsbezeichnung
     * @param string $sws_helptext
     *
     * @return PolyForm The form object for Lehrdeputat editing.
     */
    public function renderEditForm(
        array $edit_ld_user,
        array $request,
        string|int $get_round,
        Closure $field_validation,
        Closure $sws_validation,
        array $amtsbezeichnung,
        string $sws_helptext
    ): PolyForm {
        $ld_user = new PolyForm();
        echo content(53);
        echo '<h2>'.vars('edit_teaching_oblig').'</h2>';
        $ld_user->initialize($this->url_lang . $this->file_url . 'bearbeiten/' . $request['db']['edit'], 'edited');
        $ld_user->input_fixed(vars('name'), $edit_ld_user['lastname'] . ', ' . $edit_ld_user['firstname']);
        $ld_user->add((new Select('dienstbezeichnung', $amtsbezeichnung))->setDefaultValue($request['db']['dienstbezeichnung'] ?? '')->setValidation($field_validation)->setHelpText(empty($request['db']['dienstbezeichnung']) ? '<span id="dienstbezeichnung-help" class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span>' : null));
        $ld_user->add((new FormField('lehrverpflichtung'))->setDefaultValue($request['db']['lehrverpflichtung'] ?? '')->setValidation($sws_validation)->setSize('col-sm-3')->setInputAddon('SWS') ->setHelpText(empty($request['db']['lehrverpflichtung']) ? '<span id="lehrverpflichtung-help" class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true"></span> ' . $sws_helptext : null));
        $ld_user->add((new TextArea('submit_comment'))->setDefaultValue($request['db']['submit_comment'] ?? '')->setHelpText(vars('lehr_comment_hlp'))->setRequired(false));
        $ld_user->transact(vars('edit'), $this->url_lang . $this->file_url . '?r=' . $get_round);

        // Display warning only if input empty/invalid
        $this->config['js'] .= '<script>
                // For dienstbezeichnung
                const selectElement = document.getElementById("dienstbezeichnung");
                const initialValue = selectElement.value;

                const warningSign = document.getElementById("dienstbezeichnung-help");
                warningSign.style.display = (initialValue.trim() < 1) ? "inline" : "none";

                // Add an event listener for the "change" event
                selectElement.addEventListener("change", function() {
                    const currentValue = selectElement.value;
                    warningSign.style.display = (currentValue.trim() < 1) ? "inline" : "none";
                });

                // For lehrverpflichtung
                const warningSign2 = document.getElementById("lehrverpflichtung-help");
                warningSign2.style.display = (initialValue.trim() < 1) ? "inline" : "none";

                document.getElementById("lehrverpflichtung").addEventListener("input", function() {
                    warningSign2.style.display = isNaN(parseFloat(this.value.trim())) ? "inline" : "none";
                });

                </script>';

        return $ld_user;
    }


    public function renderNoDeputatRoundPage(): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo vars('no_deputat_round');
        require_once($this->url_ftp . 'templates/bottom.php');
    }


    /**
     * Renders the form for Lehrdeputat input or editing.
     *
     * @param string|int $round                      The current round identifier.
     * @param array<string, mixed> $request          Request data array (POST/GET parameters).
     * @param array<int, string> $amtsbezeichnung Mapping of job titles or categories.
     * @param string $sws_helptext                    Help text for the SWS field.
     * @param Closure(string): (string|int) $email_validation Validation function for email field; returns error message or 0.
     * @param Closure(string): (string|int) $dienstbezeichnung_validation Validation function for dienstbezeichnung field; returns error message or 0.
     * @param Closure(string): (string|int) $sws_validation Validation function for SWS field; returns error message or 0.
     *
     * @return PolyForm The generated form object.
     */
    public function renderForm(
        string|int $round,
        array $request,
        array $amtsbezeichnung,
        string $sws_helptext,
        Closure $email_validation,
        Closure $dienstbezeichnung_validation,
        Closure $sws_validation
    ): PolyForm {

        $ld_user = new PolyForm();
        echo content(53);
        echo '<h2>'.vars('create_teaching_oblig').'</h2>';

        echo '<div style="margin-top: 20px;"></div>';
        $ld_user->initialize($this->url_lang.$this->file_url.'eintragen/'.$round);
        $ld_user->add((new FormField('email'))->setDefaultValue($request['post']['email'])->setHelpText(vars('email_help_text'))->setValidation($email_validation));
        $ld_user->add((new Select('dienstbezeichnung', $amtsbezeichnung))->setDefaultValue($request['post']['dienstbezeichnung'])->setValidation($dienstbezeichnung_validation));
        $ld_user->add((new FormField('lehrverpflichtung'))->setDefaultValue($request['post']['lehrverpflichtung'])->setValidation($sws_validation)->setInputAddon('SWS') ->setSize('col-sm-3')->setHelpText($sws_helptext));
        $ld_user->add((new TextArea('submit_comment'))->setDefaultValue($request['db']['submit_comment'] ?? '')->setHelpText(vars('lehr_comment_hlp'))->setRequired(false));
        $ld_user->transact(vars('submit'), $this->url_lang.$this->file_url);

        return $ld_user;
    }


    /**
     * Render the header section for creating teaching load.
     *
     * @return void
     */
    public function renderTeachingLoadHeader(): void
    {
        require_once($this->url_ftp . 'templates/top.php');
        echo content(202);
        echo '<h2>' . vars('create_tl') . '</h2>';
        echo '<hr>';

        echo '<div class="list-group">';
    }


    /**
     * Render a list item for an unsubmitted teaching load round.
     *
     * @param array<string, mixed> $prop Associative array containing 'id', 'name', and 'timelimit' of the round.
     * @param bool $allSubmitted Flag to determine if this is the first unsubmitted round.
     * @return bool Returns false to indicate at least one unsubmitted round has been found.
     */
    public function renderUnsubmittedRound(array $prop, bool $allSubmitted): bool
    {
        if ($allSubmitted) {
            echo '<strong>' . vars('select_deputat_arbeit_round') . '</strong>';
            $allSubmitted = false;
        }

        echo '<a class="list-group-item" href="' . $this->url_lang . $this->file_url . 'eintragen/' . $prop['id'] . '">';
        echo '<h4 class="list-group-item-heading">' . $prop['name'] . '</h4>';
        echo '<p class="list-group-item-text">' . vars('datepicker') . ': ' . date('d.m.Y H:i', $prop['timelimit']) . ' Uhr</p>';
        echo '</a>';

        return $allSubmitted;
    }


    /**
     * Render message if all rounds are submitted and close the layout.
     *
     * @param bool $all_submitted Original flag indicating whether all rounds are submitted.
     * @return void
     */
    public function renderNoUnsubmittedRoundsFooter(bool $all_submitted): void
    {
        if ($all_submitted) {
            echo '<strong>' . vars('no_sem_active') . '</strong>';
        }

        echo '</div>';
        require_once($this->url_ftp . 'templates/bottom.php');
    }


    /**
     * Render the form for copying teaching obligations from one round to another.
     *
     * @param array<int,string> $all_rounds Associative array of all rounds (id => name)
     * @param array<int|string,string> $rounds_not_submitted Associative array of rounds not submitted (id => name)
     * @param callable $copy_from_validation Validation callback for the copy_from select input
     * @return PolyForm
     */
    public function renderCopyForm(array $all_rounds, array $rounds_not_submitted, callable $copy_from_validation): PolyForm
    {
        $verpfl_copy = new PolyForm();
        echo content(54);
        echo '<h2>'.vars('copy_tl').'</h2>';
        echo '<p>'.vars('sel_sem_copy').'</p>';

        $verpfl_copy->initialize($this->url_lang.$this->file_url.'kopieren', 'sent');
        $verpfl_copy->add((new Select('copy_from', $all_rounds))->setValidation($copy_from_validation));
        $verpfl_copy->add((new Select('copy_to', $rounds_not_submitted)));
        $verpfl_copy->transact(vars('continue'), $this->url_lang.$this->file_url);
        return $verpfl_copy;
    }


    /**
     * Render the approval form for copying selected teaching obligations.
     *
     * @param array<int|string,string> $all_rounds Associative array of all rounds (id => name)
     * @param array<int|string,string> $rounds_not_submitted Associative array of rounds not submitted (id => name)
     * @param array<int|string,string> $copy_verpflichtete Associative array of obligations to copy (id => label)
     * @return PolyForm
     */
    public function renderCopyApprovalForm(array $all_rounds, array $rounds_not_submitted, array $copy_verpflichtete): PolyForm
    {
        global $request;
        $verpfl_copy2 = new PolyForm();
        echo content(54);
        echo '<h2>'.vars('copy_tl').'</h2>';
        echo '<p>'.$all_rounds[$request['post']['copy_from']].' -> '.$rounds_not_submitted[$request['post']['copy_to']].'</p>';
        echo '<p>'.vars('sel_sem_copy').'</p>';
        echo '<div class="alert alert-info" role="alert">'.vars('note_person_copy').'</div>';

        $verpfl_copy2->initialize($this->url_lang.$this->file_url.'kopieren', 'sent_2');
        $verpfl_copy2->input_hidden('csrf_token_sent', $request['db']['csrf_token_sent']);
        $verpfl_copy2->input_hidden('sent', true);
        $verpfl_copy2->input_hidden('copy_approval', 'true');
        $verpfl_copy2->input_hidden('copy_from', $request['db']['copy_from']);
        $verpfl_copy2->input_hidden('copy_to', $request['db']['copy_to']);
        $verpfl_copy2->add((new MultiCheckbox('copy_id', $copy_verpflichtete)));
        $verpfl_copy2->transact(vars('lehrdeputat_copy_obligor'), $this->url_lang.$this->file_url);

        return $verpfl_copy2;
    }


    /**
     * Render an overview of teaching obligations for a selected round.
     *
     * @param array<int, string> $round
     * @param int|string $get_round The round ID or identifier from GET parameters.
     * @param int $check_submit Whether the round is submitted (0 = not submitted)
     * @param mysqli_result $req_pers MySQLi result object containing persons teaching obligations data
     * @return void
     */
    public function renderLehrverpflichtungOverview(array $round, int|string $get_round, int $check_submit, mysqli_result $req_pers): void
    {
        require_once($this->url_ftp.'templates/top.php');
        echo content(54);
        /* SWITCH ANTRAGSRUNDE */
        $round_select = new PolyForm();

        $round_select->switch_round($round, $get_round);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item"><a class="nav-link active amenu" href="'.$this->url_lang.$this->file_url.'?r='.$get_round.'">'.vars('lehrverpflichteter').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="'.$this->url_lang.'Lehrdeputate/Erfassung/Veranstaltungen?r='.$get_round.'">'.vars('events').'</a></li>';
        echo '<li class="nav-item"><a class="nav-link amenu" href="'.$this->url_lang.'Lehrdeputate/Erfassung/Arbeiten?r='.$get_round.'">'.vars('sup_work').'</a></li>';
        echo '</ul>';

        echo '<p></p>';

        if ($check_submit == 0) {
            echo '<p><a href="'.$this->url_lang.$this->file_url.'eintragen/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> '.vars('new_teaching_oblig').'</a>';
            echo ' <a href="'.$this->url_lang.$this->file_url.'kopieren/" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-duplicate" aria-hidden="true"></span> '.vars('copy_teaching_oblig').'</a></p>';
        }

        if ($check_submit != 0) {
            echo '<div class="alert alert-success" role="alert">'.vars('dep_submitted').'</div>';
        }

        $sumsws = 0;
        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>
            <th>Name</th>
            <th>'.vars('dienstbezeichnung').'</th>
            <th>'.vars('commitment').'</th>
            <th>'.vars('action').'</th>
        </tr>';
        echo '</thead>';
        echo '<tbody>';
        while ($pers = $req_pers->fetch_assoc()) {
            $sumsws += $pers['lehrverpflichtung'];
            echo '<tr>';
            if (is_null($pers['bezeichnung']) || is_null($pers['lehrverpflichtung'])) {
                echo '<td>'.$pers['lastname'].', '.$pers['firstname'].' '.'<span class="glyphicon glyphicon-warning-sign" style="color:orange" aria-hidden="true" title="'.vars('fill_fields').'"></span></td>';
            } else {
                echo '<td>'.$pers['lastname'].', '.$pers['firstname'].'</td>';
            }
            echo '<td>'.$pers['bezeichnung'].'</td>';
            echo '<td>'.$pers['lehrverpflichtung'].' SWS</td>';
            echo '<td>';
            if ($check_submit == 0) {
                echo '<a href="'.$this->url_lang.$this->file_url.'bearbeiten/'.$pers['id'].'" class="btn btn-light btn-primary" role="button"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> '.vars('edit').'</a> ';
                echo '<a href="'.$this->url_lang.$this->file_url.'loeschen/'.$pers['id'].'" class="btn btn-danger" role="button"><span class="glyphicon glyphicon-trash" aria-hidden="true"></span> '.vars('delete').'</a></a>';
            } else {
                echo vars('transmitted');
            }
            echo '</td>';
            echo '</tr>';
        }
        if ($req_pers->num_rows == 0) {
            echo '<tr><td colspan="4">'.vars('no_parties_reg').'</td></tr>';
        } else {
            echo '<tr class="active"><td colspan="2"><strong>'.vars('sum').'</strong></td><td><strong>'.number_format($sumsws, 2, '.', '').' SWS</strong></td><td></td></tr>';
        }
        echo '</tbody>';
        echo '</table>';
        require_once($this->url_ftp.'templates/bottom.php');
    }
}
