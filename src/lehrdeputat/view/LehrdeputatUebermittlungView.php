<?php

namespace koinon\lehrdeputat\view;

use mysqli_result;
use PolyForm;

class LehrdeputatUebermittlungView
{
    public string $url_lang;
    public string $file_url;
    public string $url_ftp;
    public string $url;
    /** @var array<string, mixed> */
    public array $userdata;
    public int $time;

    public function __construct()
    {
        global $url_lang, $file_url, $url, $url_ftp, $userdata, $time;
        $this->url_lang = $url_lang;
        $this->file_url = $file_url;
        $this->url_ftp = $url_ftp;
        $this->url = $url;
        $this->userdata = $userdata;
        $this->time = $time;
    }


    /**
     * Renders the header and info section for the Lehrdeputat confirmation page.
     *
     * @param string $roundTitle The title of the current round (e.g., $round[$roundId]).
     * @param int $check_submit Flag to determine whether the form should be opened (0 = show form).
     */
    public function renderLehrdeputatHeader(string $roundTitle, int $check_submit): void
    {
        require_once($this->url_ftp . 'templates/top.php');

        echo '<div class="d-print-block" style="margin-top: 5mm;"></div>';
        echo '<div class="d-print-none">';
        echo '<h1>' . vars('trTeachLoad') . ' ' . $roundTitle . '</h1>';
        echo '<p>' . vars('teachingLoadDataView') . '</p>';
        echo '<div class="panel panel-default"><div class="panel-body bg-info">';
        echo '<strong>' . vars('info') . '</strong><br />' . vars('pageOptimized') . '<br />' . vars('enterJustification');
        echo '</div></div>';
        echo '</div>';

        if ($check_submit == 0) {
            echo '<form method="post"><input type="hidden" name="submitted" value="true" />';
        }
    }


    /**
     * Renders the user info and the initial table layout for Lehrveranstaltungen.
     *
     * @param array{
     *     firstname: string,
     *     lastname: string,
     *     bezeichnung: string,
     *     lehrverpflichtung: float
     * } $usr User data.
     * @param array<int, string> $round Round name mapping.
     * @param int $roundId The ID of the current round.
     */
    public function renderLehrveranstaltungTableHeader(array $usr, array $round, int $roundId): void
    {
        global $config;
        echo '<div class="row"><hr /></div>';

        echo '<table><tr>';
        echo '<td style="width: 350px;">An den<br />Dekan der ' . $config['school_name'] . '<br />der ' . vars('tum') . '</td>';
        echo '<td><strong>' . $usr['firstname'] . ' ' . $usr['lastname'] . '</strong><br />' . $usr['bezeichnung'] .
            '<br />' . vars('lehrverpflichtung') . ' ' . $usr['lehrverpflichtung'] . ' SWS</td>';
        echo '</tr></table>';

        echo '<h3>' . vars('tl_notif') . ' ' . $round[$roundId] . '</h3>';
        echo '<h3>' . vars('veranstaltungen') . '</h3>';

        echo '<table class="table table-bordered">';
        echo '<thead><tr>';
        echo '<th>1. ' . vars('veranstaltung') .
            '<br />2. ' . vars('art') . ' d. ' . vars('veranstaltung') .
            '<br />3. ' . vars('interdiszipliaer') .
            '<br />4. nach StPl vorg. Veranstaltung' .
            '<br />5. ' . vars('comment') . '</th>';
        echo '<th>SWS</th>';
        echo '<th>Block</th>';
        echo '<th>' . vars('lehrende') . '</th>';
        echo '<th>' . vars('teilnehmer') . '</th>';
        echo '<th>' . vars('faktor') . '</th>';
        echo '<th>LUVF</th>';
        echo '</tr></thead>';
        echo '<tbody>';
    }


    /**
     * Renders a table row for a Lehrveranstaltung (teaching event).
     *
     * @param array{title: string, type: int, interdisciplinary: int, sto_vorgesehen: int,
     *  comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va Lehrveranstaltung data.
     * @param mysqli_result $lv_depusr Teaching staff with their percentages.
     * @param array<int, array{id: int, art: string, short: string, faktor: float}> $lv_category
     * @param array<int, string> $yesno Mapping for yes/no (e.g., [0 => 'No', 1 => 'Yes']).
     * @return float The calculated SWS value for this row.
     */
    public function renderLehrveranstaltungRow(array $deputat_va, mysqli_result $lv_depusr, array $lv_category, array $yesno): float
    {
        echo '<tr>';

        // Column 1
        echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' .
            $lv_category[$deputat_va['type']]['art'] . '<br />3.: ' .
            $yesno[$deputat_va['interdisciplinary']] . ', 4.: ' .
            $yesno[$deputat_va['sto_vorgesehen']];

        if (!empty($deputat_va['comments'])) {
            echo '<br />5. ' . $deputat_va['comments'];
        }
        echo '</td>';

        // Column 2: SWS
        echo '<td class="text-center">' . $deputat_va['sws'] . '</td>';

        // Column 3: Block
        echo '<td class="text-center">' . $yesno[$deputat_va['block']] . '</td>';

        // Column 4: Lehrende
        echo '<td class="text-center">';
        while ($depusr = $lv_depusr->fetch_assoc()) {
            $perc = (float) $depusr['percentage'] * 100;
            echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
        }
        echo '</td>';

        // Column 5: Teilnehmer
        echo '<td class="text-center">' . $deputat_va['teilnehmer'] . '</td>';

        // Column 6: Faktor
        echo '<td class="text-center">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';

        // Column 7: Calculated LUVF
        $calc_sws = $lv_category[$deputat_va['type']]['faktor'] * $deputat_va['percentage'] * $deputat_va['sws'];
        echo '<td class="text-center">' . number_format($calc_sws, 2) . '</td>';

        echo '</tr>';

        return $calc_sws;
    }


    /**
     * Renders the summary of teaching load, thesis work, and justification comment section for a user.
     *
     * @param mysqli_result $req_ab Result set of Abschlussarbeiten.
     * @param float $sum_lv Total calculated SWS from Lehrveranstaltungen.
     * @param float $calc_ab_anrechenbar Total anrechenbare SWS from thesis work (max 2).
     * @param array{
     *     firstname: string,
     *     lastname: string,
     *     user_id: int,
     *     lehrverpflichtung: float,
     *     submit_comment: string
     * } $usr User data.
     * @param int $check_submit 0 if not submitted, otherwise submitted.
     * @param array<int|string, array{art: string, faktor: float|int}> $ab_cat Mapping of sa_category to art and faktor.
     */
    public function renderTeachingLoadSummary(
        mysqli_result $req_ab,
        float $sum_lv,
        float $calc_ab_anrechenbar,
        array $usr,
        int $check_submit,
        array $ab_cat
    ): void {
        echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('sum_caps') . '</td><td class="text-center">' . number_format($sum_lv, 2) . '</td></tr>';
        echo '</tbody></table>';

        echo '<h3>' . vars('Abschlussarbeiten') . '</h3>';

        echo '<table class="table table-bordered"><thead><tr><th>Student</th><th>' . vars('art') . '</th><th>SWS</th></tr></thead>';
        echo '<tbody>';

        $sum_ab = 0;
        while ($deputat_ab = $req_ab->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
            echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
            echo '<td class="text-center">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
            echo '</tr>';

            $sum_ab += $ab_cat[$deputat_ab['sa_category']]['faktor'];
        }

        echo '<tr style="font-weight: bold;"><td colspan="2">' . vars('sum_caps') . '</td><td style="text-align: center;">' . number_format($calc_ab_anrechenbar, 2) . '</td></tr>';
        echo '</tbody></table>';
        $total = $calc_ab_anrechenbar + $sum_lv;
        $diff = number_format($total - $usr['lehrverpflichtung'], 2);

        echo '<div class="card"><div class="card-body bg-info">SOLL: ' . $usr['lehrverpflichtung'] . ' | IST: ' . number_format($total, 2) . ' | ' . vars('diff_caps') . ': ' . $diff . '</div></div>';

        echo '<div class="mb-3"><label for="submit_comment_' . $usr['user_id'] . '" class="form-label">' . vars('teachingLoadJustification') . '</label>';
        echo '<div>';
        if ($check_submit == 0) {
            echo '<textarea name="submit_comment_' . $usr['user_id'] . '" id="submit_comment_' . $usr['user_id'] . '" class="form-control" rows="3">' . $usr['submit_comment'] . '</textarea>';
        } else {
            echo '<p>' . nl2br((string)$usr['submit_comment']) . '</p>';
        }
        echo '</div>';
        echo '</div>';

        echo '<div class="page-break"></div>';
        echo '<div class="d-print-none"><br /><br /><br /></div>';
    }



    /**
     * Renders the teaching load confirmation form or confirmation summary based on submission status.
     *
     * @param array<int, string> $round List of rounds, indexed by ID.
     * @param int|string $roundId Current round ID.
     * @param int $check_submit 0 if not submitted, 1 if already submitted.
     * @param string $url Base URL for images.
     * @param mysqli_result $check_req Result set with submitter data (required only if $check_submit !== 0).
     * @return void
     */
    public function renderTeachingLoadConfirmationForm(
        array $round,
        int|string $roundId,
        int $check_submit,
        string $url,
        mysqli_result $check_req
    ): void {
        echo '<p></p>';
        echo '<div class="row"><hr /></div>';
        echo '<h2>' . vars('teachingLoadForThe') . ' ' . $round[$roundId] . '</h2>';
        echo '<h3>' . vars('bnUOfData') . '</h3>';

        echo '<div class="mb-3">';

        if ($check_submit === 0) {
            echo '
        <style>
            .flicker-checkbox {
                transform: scale(1.3);
                accent-color: #000;
                border: 1px solid #000;
                vertical-align: top;
                margin-top: 4px;
            }

            .flicker-checkbox:not(:checked) {
                animation: flicker-border 1s infinite alternate;
            }

            @keyframes flicker-border {
                0% {
                    box-shadow: 0 0 0 #000;
                    border-color: #000;
                }
                50% {
                    box-shadow: 0 0 8px rgba(55,161,52,0.53);
                    border-color: rgba(52,133,31,0.78);
                }
                100% {
                    box-shadow: 0 0 0 #000;
                    border-color: #000;
                }
            }

            .checkbox-label-wrap {
                display: flex;
                align-items: flex-start;
                gap: 10px;
            }

            .checkbox-label-wrap label {
                margin: 0;
            }
        </style>

        <div class="checkbox-label-wrap">
            <input type="checkbox" class="form-check-input flicker-checkbox" name="agb" value="accept" id="agb" />
            <label for="agb" class="form-label">' . vars('teachingLoadCorrectMessage') . '</label>
        </div>';
        } else {
            echo '
        <style>
            .checkbox-label-wrap {
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .checkbox-label-wrap img {
                height: 20px;
            }

            .checkbox-label-wrap label {
                margin: 0;
            }
        </style>

        <div class="checkbox-label-wrap">
            <img src="' . $url . 'img/1.png" alt="Checkbox" />
            <label class="form-label">' . vars('teachingLoadCorrectMessage') . '</label>
        </div>';
        }

        echo '</div>';
        echo '<p><strong>' . vars('transmissionAttentionMessage') . '</strong></p>';

        if ($check_submit === 0) {
            echo '<p><input type="submit" value="' . vars('lehrdeputat_teaching_sumbit') . '" class="btn btn-success" role="button" /> 
              <input type="button" value="' . vars('abort') . '" onclick="window.location.href=\'' . $this->url_lang . $this->file_url . '\'" class="btn btn-danger" role="button"></p>';
            echo '</form>';
        } else {
            if ($check_req !== null && $submit_data = $check_req->fetch_assoc()) {
                echo '<table><tr><td style="width: 300px;">' . vars('munich') . ', den <strong>' . date('d.m.Y', (int) $submit_data['timestamp']) . '</strong></td>';
                echo '<td style="width: 300px;">' . $submit_data['lastname'] . ', ' . $submit_data['firstname'] . ' ' . vars('digiBestaetigt') . '<br /><hr /></td></tr></table>';
            }

            echo '<div class="noprint">
            <a onclick="window.print()" class="btn btn-info">
                <span class="glyphicon glyphicon-print" aria-hidden="true"></span> ' . vars('drucken') . '
            </a>
            <a href="' . $this->url_lang . $this->file_url . '" class="btn btn-secondary">' . vars('back') . '</a>
        </div>';
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }


    /**
     * Renders the page header, navigation tabs, round switch dropdown, and status alert.
     *
     * @param int $get_round Currently selected round.
     * @param array<int, string> $round Round ID used for switch_round.
     * @param int $check_submit 0 if not submitted, otherwise submitted.
     * @return void
     */
    public function renderTeachingLoadHeaderAndTabs(
        int $get_round,
        array $round,
        int $check_submit
    ): void {
        require_once($this->url_ftp . 'templates/top.php');

        echo content(200);

        echo '<br>';
        echo '<ul class="nav nav-tabs" role="tablist">';
        echo '<li class="nav-item">
            <a class="nav-link active amenu" href="' . $this->url_lang . $this->file_url . '?r=' . $get_round . '">' . vars('uebermittlung') . '</a>
          </li>';
        echo '<li class="nav-item">
            <a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Bestaetigung">' . vars('bestaetigung') . '</a>
          </li>';
        echo '<li class="nav-item">
            <a class="nav-link amenu" href="' . $this->url_lang . 'Lehrdeputate/Freigabe/Export">Export</a>
          </li>';
        echo '</ul>';

        echo '<p></p>';

        // Round selector
        $round_select = new PolyForm();
        $round_select->switch_round($round, $get_round);
        echo '<p></p>';

        // Success alert if submitted
        if ($check_submit !== 0) {
            echo '<div class="alert alert-success" role="alert">' . vars('deputiesReleased') . '</div>';
        }
    }


    /**
     * Renders the accordion structure for a user's Lehrveranstaltung summary.
     *
     * @param array{id: int, firstname: string, lastname: string} $deputat_usr Array containing user info.
     * @param float $sum_lv Total SWS for the user's Lehrveranstaltungen.
     */
    public function renderTeachingLoadAccordion(array $deputat_usr, float $sum_lv): void
    {
        echo '<h4>' . $deputat_usr['firstname'] . ' ' . $deputat_usr['lastname'] . '</h4>';

        echo '<div class="accordion" id="accordion_' . $deputat_usr['id'] . '">';
        echo '<div class="accordion-item mb-3">';
        echo '<h2 class="accordion-header" id="heading_' . $deputat_usr['id'] . '_1">';
        echo '<button class="accordion-button collapsed d-flex justify-content-between" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_' . $deputat_usr['id'] . '_1" aria-expanded="false" aria-controls="collapse_' . $deputat_usr['id'] . '_1">';
        echo '<div class="d-flex w-100 justify-content-between">';
        echo '<span class="prop_title">' . vars('veranstaltung') . '</span><span class="prop_cost me-3">' . number_format($sum_lv, 2) . '</span>';
        echo '</div>';
        echo '</button>';
        echo '</h2>';
        echo '<div id="collapse_' . $deputat_usr['id'] . '_1" class="accordion-collapse collapse" aria-labelledby="heading_' . $deputat_usr['id'] . '_1" data-bs-parent="#accordion_' . $deputat_usr['id'] . '">';
        echo '<div class="accordion-body">';

        echo '<table class="table table-striped table-bordered">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>1. ' . vars('veranstaltung') . '<br />2. ' . vars('art') . ' d. ' . vars('veranstaltung') . '<br />3. ' . vars('interdiszipliaer') . '<br />4. nach StPl vorg. Veranstaltung<br />5. ' . vars('comment') . '</th>';
        echo '<th>SWS</th><th>Block</th>';
        echo '<th>Lehrende</th><th>' . vars('teilnehmer') . '</th>';
        echo '<th>' . vars('lehrende') . '</th><th>LUVF</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
    }



    /**
     * Renders a single table row for a Lehrveranstaltung entry.
     *
     * @param array{title: string, id: int, type: int, interdisciplinary: int, sto_vorgesehen: int,
     *  comments?: string, sws: float, block: int, teilnehmer: int, percentage: float} $deputat_va Lehrveranstaltung data.
     * @param mysqli_result $lv_depusr MySQLi result of assigned teaching staff.
     * @param array<int, float|int> $calc_sws Calculated SWS values indexed by veranstaltung ID.
     * @param array<int, string> $yesno
     * @param array<int, array{id: int, art: string, short: string, faktor: float}> $lv_category
     */
    public function renderTeachingLoadTableRow(
        array $deputat_va,
        mysqli_result $lv_depusr,
        array $calc_sws,
        array $yesno,
        array $lv_category
    ): void {
        echo '<tr>';
        echo '<td><strong>' . $deputat_va['title'] . '</strong><br />' .
            $lv_category[$deputat_va['type']]['art'] . '<br />' .
            $yesno[$deputat_va['interdisciplinary']] . '<br />' .
            $yesno[$deputat_va['sto_vorgesehen']];

        if (!empty($deputat_va['comments'])) {
            echo '<br />' . $deputat_va['comments'];
        }
        echo '</td>';

        echo '<td class="text-center">' . $deputat_va['sws'] . '</td>';
        echo '<td class="text-center">' . $yesno[$deputat_va['block']] . '</td>';

        echo '<td class="text-center">';
        while ($depusr = $lv_depusr->fetch_assoc()) {
            $perc = (float) $depusr['percentage'] * 100;
            echo $depusr['firstname'] . ' ' . $depusr['lastname'] . ' (' . $perc . '%)<br />';
        }
        echo '</td>';

        echo '<td class="text-center">' . $deputat_va['teilnehmer'] . '</td>';
        echo '<td class="text-center">' . $lv_category[$deputat_va['type']]['faktor'] . '</td>';

        echo '<td class="text-center">';
        if (isset($calc_sws[$deputat_va['id']])) {
            echo number_format($calc_sws[$deputat_va['id']], 2);
        }
        echo '</td>';

        echo '</tr>';
    }


    /**
     * Renders the Abschlussarbeiten (thesis) and summary section for a user.
     *
     * @param array{id: int, firstname: string, lastname: string, lehrverpflichtung: float} $deputat_usr
     * @param float $sum_lv Total SWS from courses.
     * @param float $calc_ab_anrechenbar Calculated thesis SWS.
     * @param mysqli_result $req_ab Result set containing thesis data.
     * @param array<int, array{id: int, art: string, faktor: float}> $ab_cat
     */
    public function renderTeachingLoadThesisSection(array $deputat_usr, float $sum_lv, float $calc_ab_anrechenbar, mysqli_result $req_ab, array $ab_cat): void
    {
        echo '<tr style="font-weight: bold;"><td colspan="6">' . vars('sum') . '</td><td style="text-align: center;">' . number_format($sum_lv, 2) . '</td></tr>';
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        echo '<div class="accordion-item mb-3">';
        echo '<h2 class="accordion-header" id="heading_' . $deputat_usr['id'] . '_2">';
        echo '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_' . $deputat_usr['id'] . '_2" aria-expanded="false" aria-controls="collapse_' . $deputat_usr['id'] . '_2">';
        echo '<div class="d-flex w-100 justify-content-between">';
        echo '<span class="prop_title">' . vars('Abschlussarbeiten') . '</span><span class="prop_cost me-3">' . number_format($calc_ab_anrechenbar, 2) . '</span>';
        echo '</div>';
        echo '</button>';
        echo '</h2>';
        echo '<div id="collapse_' . $deputat_usr['id'] . '_2" class="accordion-collapse collapse" aria-labelledby="heading_' . $deputat_usr['id'] . '_2" data-bs-parent="#accordion_' . $deputat_usr['id'] . '">';
        echo '<div class="accordion-body">';

        echo '<table class="table table-striped table-bordered">';
        echo '<thead>';
        echo '<tr><th>Student</th><th>' . vars('art') . '</th><th>SWS</th></tr>';
        echo '</thead>';
        $sum_ab = 0;
        echo '<tbody>';
        while ($deputat_ab = $req_ab->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $deputat_ab['firstname'] . ' ' . $deputat_ab['lastname'] . ' (' . $deputat_ab['matrikel'] . ')</td>';
            echo '<td>' . $ab_cat[$deputat_ab['sa_category']]['art'] . '</td>';
            echo '<td class="text-center">' . $ab_cat[$deputat_ab['sa_category']]['faktor'] . '</td>';
            echo '</tr>';

            $sum_ab = $sum_ab + $ab_cat[$deputat_ab['sa_category']]['faktor'];
        }
        echo '<tr class="fw-bold"><td colspan="2">' . vars('sum_caps') . '</td><td class="text-center">' . number_format($sum_ab, 2) . '</td></tr>';
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        $total = $calc_ab_anrechenbar + $sum_lv;
        $diff = $total - (float) $deputat_usr['lehrverpflichtung'];
        $total = number_format($total, 2);
        $diff = number_format($diff, 2);

        $col = ($diff < 0) ? '#cb2c22' : '#090';
        echo '<div class="card mb-3">';
        echo '<div class="card-body bg-info">';
        echo 'SOLL: ' . $deputat_usr['lehrverpflichtung'] . ' | IST: ' . $total . ' | <span style="color:' . $col . ';">' . vars('difference') . ': ' . $diff . '</span>';
        echo '</div>';
        echo '</div>';
    }


    /**
     * Renders the submission check buttons and messages based on error status and submission check flag.
     *
     * @param bool $error_flag Indicates if there are validation errors.
     * @param int $check_submit Indicates whether submission check has been completed (0 = not submitted, >0 = submitted).
     * @param string|int $get_round The round ID or identifier used in the URL.
     */
    public function renderSubmissionActions(bool $error_flag, int $check_submit, string|int $get_round): void
    {
        if (!$error_flag) {
            echo '<p class="mb-2"></p>';
            if ($check_submit === 0) {
                echo '<p><a href="' . $this->url_lang . $this->file_url . $get_round . '/" class="btn btn-success" role="button"><strong>' . vars('checkTeachingLoad') . '</strong></a>' . vars('transmissionNextPage') . '</p>';
            }
        } else {
            echo '<p class="text-danger fw-bold">' . vars('fill_yellow_triangle') . "</p>";
        }

        if ($check_submit !== 0) {
            echo '<p><a href="' . $this->url_lang . $this->file_url . $get_round . '/" class="btn btn-primary" role="button">' . vars('recheckDatasheet') . '</a></p>';
        }

        require_once($this->url_ftp . 'templates/bottom.php');
    }

}
